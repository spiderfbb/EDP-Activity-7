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

if (empty($input['clearance_id'])) {
    sendResponse(false, [], "Clearance ID is required");
}

try {
    $db = DatabaseConnection::getInstance();
    
    $stmt = $db->conn->prepare("SELECT * FROM clearances WHERE control_number = ? OR clearance_id = ?");
    $stmt->execute([$input['clearance_id'], $input['clearance_id']]);
    $record = $stmt->fetch();
    
    if (!$record) {
        sendResponse(false, [], 'Record not found');
    }
    
    $stmt = $db->conn->prepare("
        UPDATE clearances 
        SET requestor_name = ?, document_type = ?, purpose = ?, 
            date_issued = ?, fee_amount = ?, clearance_status = ?
        WHERE control_number = ? OR clearance_id = ?
    ");
    
    $status = !empty($input['status']) ? $input['status'] : $record['clearance_status'];
    
    $stmt->execute([
        $input['requestor'] ?? $record['requestor_name'],
        $input['type'] ?? $record['document_type'],
        $input['purpose'] ?? $record['purpose'],
        $input['date'] ?? $record['date_issued'],
        $input['fee'] ?? $record['fee_amount'],
        $status,
        $input['clearance_id'],
        $input['clearance_id']
    ]);
    
    sendResponse(true, [], 'Clearance updated successfully');
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
