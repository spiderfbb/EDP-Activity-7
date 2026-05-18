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

if (empty($input['emergency_id'])) {
    sendResponse(false, [], "Emergency ID is required");
}

try {
    $db = DatabaseConnection::getInstance();
    
    $stmt = $db->conn->prepare("SELECT incident_status FROM emergency_records WHERE incident_code = ? OR emergency_id = ?");
    $stmt->execute([$input['emergency_id'], $input['emergency_id']]);
    $record = $stmt->fetch();
    
    if (!$record) {
        sendResponse(false, [], 'Record not found');
    }
    
    $statuses = ['Ongoing', 'Resolved'];
    $current_index = array_search($record['incident_status'], $statuses);
    if ($current_index === false) { $current_index = 0; }
    
    $next_status = $statuses[($current_index + 1) % count($statuses)];
    
    if (!empty($input['status'])) {
        $next_status = $input['status'];
    }
    
    $stmt = $db->conn->prepare("UPDATE emergency_records SET incident_status = ? WHERE incident_code = ? OR emergency_id = ?");
    $stmt->execute([$next_status, $input['emergency_id'], $input['emergency_id']]);
    
    sendResponse(true, ['new_status' => $next_status], 'Emergency status updated');
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
