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

if (empty($input['clearance_id'])) {
    sendResponse(false, [], "Clearance ID is required");
}

try {
    $db = DatabaseConnection::getInstance();
    $stmt = $db->conn->prepare("DELETE FROM clearances WHERE control_number = ? OR clearance_id = ?");
    $stmt->execute([$input['clearance_id'], $input['clearance_id']]);
    
    if ($stmt->rowCount() > 0) {
        sendResponse(true, [], 'Clearance record deleted successfully');
    } else {
        sendResponse(false, [], 'Record not found');
    }
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
