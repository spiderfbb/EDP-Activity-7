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

if (empty($input['curfew_id'])) {
    sendResponse(false, [], "Curfew ID is required");
}

try {
    $db = DatabaseConnection::getInstance();
    
    // Find the violation record ID
    $stmt = $db->conn->prepare("SELECT id FROM curfew_violations WHERE violation_code = ? OR id = ?");
    $stmt->execute([$input['curfew_id'], $input['curfew_id']]);
    $record = $stmt->fetch();
    
    if (!$record) {
        sendResponse(false, [], 'Record not found');
    }
    
    $violation_id = $record['id'];
    
    // Begin transaction for relational safety
    $db->conn->beginTransaction();
    
    // If this is a quick status/guardian toggle from the table (legacy style support)
    if (isset($input['status']) && count($input) <= 3 && !isset($input['violators'])) {
        $stmt = $db->conn->prepare("UPDATE curfew_violations SET status = ? WHERE id = ?");
        $stmt->execute([$input['status'], $violation_id]);
    } else {
        // Full edit
        $required_fields = ['datetime', 'location', 'type', 'description', 'status'];
        foreach ($required_fields as $field) {
            if (empty($input[$field])) {
                throw new Exception("Field $field is required");
            }
        }
        
        if (empty($input['violators']) || !is_array($input['violators'])) {
            throw new Exception("At least one violator is required");
        }
        
        // 1. Update curfew_violations
        $stmtUpdate = $db->conn->prepare("
            UPDATE curfew_violations 
            SET violation_date = ?, location = ?, violation_type = ?, description = ?, status = ?
            WHERE id = ?
        ");
        $stmtUpdate->execute([
            $input['datetime'],
            $input['location'],
            $input['type'],
            $input['description'],
            $input['status'],
            $violation_id
        ]);
        
        // 2. Delete old violators
        $stmtDel = $db->conn->prepare("DELETE FROM curfew_violators WHERE violation_id = ?");
        $stmtDel->execute([$violation_id]);
        
        // 3. Insert new violators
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
            
            if ($person_type === 'resident' && $resident_id) {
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
    }
    
    $db->conn->commit();
    sendResponse(true, [], 'Curfew record updated successfully');
    
} catch (Exception $e) {
    if ($db->conn->inTransaction()) {
        $db->conn->rollBack();
    }
    sendResponse(false, [], 'Error: ' . $e->getMessage());
}
?>
