<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: DELETE');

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
    $stmt = $db->conn->prepare("DELETE FROM blotter_records WHERE blotter_code = ? OR blotter_id = ?");
    $stmt->execute([$input['blotter_id'], $input['blotter_id']]);
    
    if ($stmt->rowCount() > 0) {
        sendResponse(true, [], 'Blotter record deleted successfully');
    } else {
        sendResponse(false, [], 'Record not found');
    }
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
