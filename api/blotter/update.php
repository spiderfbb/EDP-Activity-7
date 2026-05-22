<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT');

require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/security.php';
require_once '../../utils/session.php';

requireLogin();

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) { sendResponse(false, [], "Invalid JSON input"); }
$input = sanitizeInput($input);

if (empty($input['blotter_id'])) {
    sendResponse(false, [], "Blotter ID is required");
}

try {
    $db = DatabaseConnection::getInstance();
    
    // Check if it is a simple rapid status toggle
    $is_simple_status = isset($input['status']) && !isset($input['incident_type']) && !isset($input['complainants']);
    
    if ($is_simple_status) {
        $stmt = $db->conn->prepare("SELECT id, status FROM incident_reports WHERE case_id = ? OR id = ?");
        $stmt->execute([$input['blotter_id'], $input['blotter_id']]);
        $record = $stmt->fetch();
        
        if (!$record) {
            sendResponse(false, [], 'Record not found');
        }
        
        $statuses = ['Pending', 'In Progress', 'Resolved', 'Closed'];
        $current_index = array_search($record['status'], $statuses);
        if ($current_index === false) { $current_index = 0; }
        
        $next_status = $statuses[($current_index + 1) % count($statuses)];
        
        if (!empty($input['status'])) {
            $next_status = $input['status'];
            // Handle mapping if old status values are sent
            if ($next_status === 'Under Investigation' || $next_status === 'Active') {
                $next_status = 'Pending';
            } else if ($next_status === 'Settled' || $next_status === 'Dismissed' || $next_status === 'Escalated') {
                $next_status = 'Resolved';
            }
        }
        
        $stmt = $db->conn->prepare("UPDATE incident_reports SET status = ? WHERE case_id = ? OR id = ?");
        $stmt->execute([$next_status, $input['blotter_id'], $input['blotter_id']]);
        
        sendResponse(true, ['new_status' => $next_status], 'Blotter status updated');
    } else {
        // FULL UPDATE WITH TRANSACTION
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

        // Validate Non-resident complainants must include address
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

        // Validate respondent types strictly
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

        // Fetch original record id
        $stmtCheck = $db->conn->prepare("SELECT id FROM incident_reports WHERE case_id = ? OR id = ?");
        $stmtCheck->execute([$input['blotter_id'], $input['blotter_id']]);
        $record = $stmtCheck->fetch();
        if (!$record) {
            sendResponse(false, [], "Record not found");
        }
        $incident_id = $record['id'];

        $db->conn->beginTransaction();

        // 1. Update basic report metadata
        $stmtReport = $db->conn->prepare("
            UPDATE incident_reports SET 
                incident_type = ?, description = ?, location = ?, incident_date = ?, 
                status = ?, severity = ?, assigned_officer = ? 
            WHERE id = ?
        ");
        $stmtReport->execute([
            $input['incident_type'],
            $input['description'],
            $input['location'],
            $input['incident_date'],
            $input['status'] ?? 'Pending',
            !empty($input['severity']) ? $input['severity'] : null,
            !empty($input['assigned_officer']) ? $input['assigned_officer'] : null,
            $incident_id
        ]);

        // 2. Delete existing participants
        $stmtDel = $db->conn->prepare("DELETE FROM incident_participants WHERE incident_id = ?");
        $stmtDel->execute([$incident_id]);

        // 3. Re-insert complainants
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
        
        // 4. Re-insert respondents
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
        sendResponse(true, [], 'Incident report updated successfully');
    }
    
} catch (PDOException $e) {
    if (isset($db) && $db->conn->inTransaction()) {
        $db->conn->rollBack();
    }
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
