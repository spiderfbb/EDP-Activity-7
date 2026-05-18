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
    
    $stmt = $db->conn->prepare("SELECT case_status FROM blotter_records WHERE blotter_code = ? OR blotter_id = ?");
    $stmt->execute([$input['blotter_id'], $input['blotter_id']]);
    $record = $stmt->fetch();
    
    if (!$record) {
        sendResponse(false, [], 'Record not found');
    }
    
    $statuses = ['Active', 'Under Investigation', 'Settled', 'Dismissed'];
    $current_index = array_search($record['case_status'], $statuses);
    if ($current_index === false) { $current_index = 0; }
    
    $next_status = $statuses[($current_index + 1) % count($statuses)];
    
    if (!empty($input['status'])) {
        $next_status = $input['status'];
    }
    
    $stmt = $db->conn->prepare("UPDATE blotter_records SET case_status = ? WHERE blotter_code = ? OR blotter_id = ?");
    $stmt->execute([$next_status, $input['blotter_id'], $input['blotter_id']]);
    
    sendResponse(true, ['new_status' => $next_status], 'Blotter status updated');
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
