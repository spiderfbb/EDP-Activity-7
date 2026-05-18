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
    
    $stmt = $db->conn->prepare("SELECT guardian_notified FROM curfew_records WHERE record_code = ? OR curfew_id = ?");
    $stmt->execute([$input['curfew_id'], $input['curfew_id']]);
    $record = $stmt->fetch();
    
    if (!$record) {
        sendResponse(false, [], 'Record not found');
    }
    
    $next_status = $record['guardian_notified'] === 'Yes' ? 'No' : 'Yes';
    
    if (isset($input['guardian'])) {
        $next_status = $input['guardian'];
    }
    
    $stmt = $db->conn->prepare("UPDATE curfew_records SET guardian_notified = ? WHERE record_code = ? OR curfew_id = ?");
    $stmt->execute([$next_status, $input['curfew_id'], $input['curfew_id']]);
    
    sendResponse(true, ['new_status' => $next_status], 'Curfew status updated');
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
