<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/security.php';
require_once '../../utils/session.php';

requireLogin();

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) { $input = $_POST; }
$input = sanitizeInput($input);

// Validate basic fields
$required_fields = ['incident_type', 'incident_date', 'location', 'description', 'complainants', 'respondents'];
foreach ($required_fields as $field) {
    if (empty($input[$field])) {
        sendResponse(false, [], "Field $field is required");
    }
}

// Validate complainants and respondents
if (!is_array($input['complainants']) || empty($input['complainants'])) {
    sendResponse(false, [], "At least one complainant is required");
}
if (!is_array($input['respondents']) || empty($input['respondents'])) {
    sendResponse(false, [], "At least one respondent is required");
}

// 1. Validate Non-resident complainants must include address
foreach ($input['complainants'] as $index => $comp) {
    $person_type = $comp['person_type'] ?? 'non_resident';
    if ($person_type === 'non_resident') {
        if (empty($comp['full_name'])) {
            sendResponse(false, [], "Complainant #" . ($index + 1) . " (Non-Resident) must include a full name");
        }
        if (empty($comp['address'])) {
            sendResponse(false, [], "Complainant #" . ($index + 1) . " (Non-Resident) must include an address");
        }
    } else {
        if (empty($comp['resident_id'])) {
            sendResponse(false, [], "Complainant #" . ($index + 1) . " (Resident) must include a selected resident");
        }
    }
}

// 2. Validate respondent types strictly
foreach ($input['respondents'] as $index => $resp) {
    $person_type = $resp['person_type'] ?? 'unknown';
    if (!in_array($person_type, ['resident', 'non_resident', 'official', 'unknown'])) {
        sendResponse(false, [], "Respondent #" . ($index + 1) . " has an invalid person type");
    }
    
    if ($person_type === 'resident' && empty($resp['resident_id'])) {
        sendResponse(false, [], "Respondent #" . ($index + 1) . " (Resident) must include a selected resident");
    }
    if ($person_type === 'official' && empty($resp['official_id'])) {
        sendResponse(false, [], "Respondent #" . ($index + 1) . " (Official) must include a selected official");
    }
    if ($person_type === 'non_resident' && empty($resp['full_name'])) {
        sendResponse(false, [], "Respondent #" . ($index + 1) . " (Non-Resident) must include a full name");
    }
}

try {
    $db = DatabaseConnection::getInstance();
    $db->conn->beginTransaction();
    
    // Generate case code: BLT-YYYY-XXX
    $year = date('Y');
    $stmt = $db->conn->prepare("SELECT MAX(id) as max_id FROM incident_reports");
    $stmt->execute();
    $row = $stmt->fetch();
    $next_id = ($row['max_id'] ?? 0) + 1;
    $case_id = "BLT-$year-" . str_pad($next_id, 3, '0', STR_PAD_LEFT);
    
    // Insert basic report
    $stmtReport = $db->conn->prepare("
        INSERT INTO incident_reports (
            case_id, incident_type, description, location, incident_date, 
            status, severity, assigned_officer, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmtReport->execute([
        $case_id,
        $input['incident_type'],
        $input['description'],
        $input['location'],
        $input['incident_date'],
        $input['status'] ?? 'Pending',
        !empty($input['severity']) ? $input['severity'] : null,
        !empty($input['assigned_officer']) ? $input['assigned_officer'] : null,
        $_SESSION['user_id']
    ]);
    
    $incident_id = $db->conn->lastInsertId();
    
    // Insert complainants
    $stmtPart = $db->conn->prepare("
        INSERT INTO incident_participants (
            incident_id, role, person_type, resident_id, official_id, 
            full_name, contact_number, address, notes
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    foreach ($input['complainants'] as $comp) {
        $p_type = $comp['person_type'] ?? 'non_resident';
        if ($p_type === 'resident') {
            $stmtRes = $db->conn->prepare("SELECT TRIM(REGEXP_REPLACE(CONCAT(first_name, ' ', COALESCE(middle_name, ''), ' ', last_name), ' +', ' ')) as name, contact_number FROM residents WHERE resident_id = ?");
            $stmtRes->execute([$comp['resident_id']]);
            $resDetails = $stmtRes->fetch();
            
            $stmtPart->execute([
                $incident_id, 'complainant', 'resident',
                $comp['resident_id'], null,
                $resDetails['name'] ?? null,
                $resDetails['contact_number'] ?? null,
                null, null
            ]);
        } else {
            $stmtPart->execute([
                $incident_id, 'complainant', 'non_resident',
                null, null,
                $comp['full_name'],
                $comp['contact_number'] ?? null,
                $comp['address'],
                null
            ]);
        }
    }
    
    // Insert respondents
    foreach ($input['respondents'] as $resp) {
        $p_type = $resp['person_type'] ?? 'unknown';
        if ($p_type === 'resident') {
            $stmtRes = $db->conn->prepare("SELECT TRIM(REGEXP_REPLACE(CONCAT(first_name, ' ', COALESCE(middle_name, ''), ' ', last_name), ' +', ' ')) as name, contact_number FROM residents WHERE resident_id = ?");
            $stmtRes->execute([$resp['resident_id']]);
            $resDetails = $stmtRes->fetch();
            
            $stmtPart->execute([
                $incident_id, 'respondent', 'resident',
                $resp['resident_id'], null,
                $resDetails['name'] ?? null,
                $resDetails['contact_number'] ?? null,
                null, null
            ]);
        } else if ($p_type === 'official') {
            $stmtOff = $db->conn->prepare("SELECT full_name, contact_number FROM barangay_officials WHERE official_id = ?");
            $stmtOff->execute([$resp['official_id']]);
            $offDetails = $stmtOff->fetch();
            
            $stmtPart->execute([
                $incident_id, 'respondent', 'official',
                null, $resp['official_id'],
                $offDetails['full_name'] ?? null,
                $offDetails['contact_number'] ?? null,
                null, null
            ]);
        } else if ($p_type === 'non_resident') {
            $stmtPart->execute([
                $incident_id, 'respondent', 'non_resident',
                null, null,
                $resp['full_name'],
                $resp['contact_number'] ?? null,
                $resp['address'] ?? null,
                null
            ]);
        } else {
            // Unknown
            $stmtPart->execute([
                $incident_id, 'respondent', 'unknown',
                null, null,
                'Unknown Person',
                null, null,
                !empty($resp['notes']) ? $resp['notes'] : null
            ]);
        }
    }
    
    $db->conn->commit();
    sendResponse(true, ['incident_id' => $incident_id, 'case_id' => $case_id], 'Incident report filed successfully');
    
} catch (PDOException $e) {
    if (isset($db) && $db->conn->inTransaction()) {
        $db->conn->rollBack();
    }
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
