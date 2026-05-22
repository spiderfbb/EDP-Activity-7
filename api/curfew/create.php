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

$required_fields = ['datetime', 'location', 'type', 'description', 'status'];
foreach ($required_fields as $field) {
    if (empty($input[$field])) {
        sendResponse(false, [], "Field $field is required");
    }
}

if (empty($input['violators']) || !is_array($input['violators'])) {
    sendResponse(false, [], "At least one violator is required");
}

try {
    $db = DatabaseConnection::getInstance();
    
    // Begin transaction for relational safety
    $db->conn->beginTransaction();
    
    // Generate violation code: CRF-YYYY-XXX
    $year = date('Y', strtotime($input['datetime']));
    $stmt = $db->conn->prepare("SELECT MAX(id) as max_id FROM curfew_violations");
    $stmt->execute();
    $row = $stmt->fetch();
    $next_id = ($row['max_id'] ?? 0) + 1;
    $violation_code = "CRF-$year-" . str_pad($next_id, 3, '0', STR_PAD_LEFT);
    
    // Insert into curfew_violations
    $stmtViolation = $db->conn->prepare("
        INSERT INTO curfew_violations (
            violation_code, violation_date, location, violation_type, description, status, logged_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmtViolation->execute([
        $violation_code,
        $input['datetime'],
        $input['location'],
        $input['type'],
        $input['description'],
        $input['status'],
        $_SESSION['user_id']
    ]);
    
    $violation_id = $db->conn->lastInsertId();
    
    // Insert violators
    $stmtViolator = $db->conn->prepare("
        INSERT INTO curfew_violators (
            violation_id, person_type, resident_id, full_name, contact_number, address
        ) VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    foreach ($input['violators'] as $v) {
        $person_type = $v['person_type'] ?? 'resident';
        $resident_id = !empty($v['resident_id']) ? intval($v['resident_id']) : null;
        $full_name = $v['full_name'] ?? '';
        $contact_number = !empty($v['contact_number']) ? $v['contact_number'] : null;
        $address = !empty($v['address']) ? $v['address'] : null;
        
        // If resident is selected, ensure we auto-resolve correct details if left empty
        if ($person_type === 'resident' && $resident_id) {
            $stmtRes = $db->conn->prepare("
                SELECT CONCED = CONCAT(first_name, ' ', last_name), contact_number, street_address 
                FROM residents 
                WHERE resident_id = ?
            ");
            // Wait, let's just query first_name and last_name to build full_name
            $stmtRes = $db->conn->prepare("SELECT first_name, last_name, contact_number, street_address FROM residents WHERE resident_id = ?");
            $stmtRes->execute([$resident_id]);
            if ($res = $stmtRes->fetch()) {
                $full_name = $res['first_name'] . ' ' . $res['last_name'];
                if (empty($contact_number)) { $contact_number = $res['contact_number']; }
                if (empty($address)) { $address = $res['street_address']; }
            }
        }
        
        $stmtViolator->execute([
            $violation_id,
            $person_type,
            $resident_id,
            $full_name,
            $contact_number,
            $address
        ]);
    }
    
    $db->conn->commit();
    sendResponse(true, ['violation_id' => $violation_id, 'violation_code' => $violation_code], 'Curfew violation logged successfully');
    
} catch (PDOException $e) {
    if ($db->conn->inTransaction()) {
        $db->conn->rollBack();
    }
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
