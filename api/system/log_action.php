<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/security.php';
require_once '../../utils/session.php';

// Ensure the user is logged in
requireLogin();

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

$action_type = isset($input['action_type']) ? trim(strtoupper($input['action_type'])) : '';
$table_name = isset($input['table_name']) ? trim($input['table_name']) : '';
$record_id = isset($input['record_id']) ? intval($input['record_id']) : 0;
$description = isset($input['description']) ? trim($input['description']) : '';

// Validation
$allowed_actions = ['INSERT', 'UPDATE', 'DELETE', 'VIEW'];
if (!in_array($action_type, $allowed_actions)) {
    sendResponse(false, [], 'Invalid action type.');
}

if (empty($table_name) || strlen($table_name) > 60 || !preg_match('/^[a-zA-Z0-9_]+$/', $table_name)) {
    sendResponse(false, [], 'Invalid table name format.');
}

if (strlen($description) > 255) {
    $description = substr($description, 0, 252) . '...';
}

try {
    $db = DatabaseConnection::getInstance();
    
    $stmt = $db->conn->prepare("
        INSERT INTO audit_logs (table_name, record_id, action_type, changed_by, description, ip_address)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $user_id = $_SESSION['user_id'] ?? null;
    
    $result = $stmt->execute([
        $table_name,
        $record_id,
        $action_type,
        $user_id,
        $description,
        $ip
    ]);
    
    if ($result) {
        sendResponse(true, [], 'Action logged successfully.');
    } else {
        sendResponse(false, [], 'Failed to insert audit log.');
    }
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
