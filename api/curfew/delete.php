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

if (empty($input['curfew_id'])) {
    sendResponse(false, [], "Curfew ID is required");
}

try {
    $db = DatabaseConnection::getInstance();
    $stmt = $db->conn->prepare("DELETE FROM curfew_records WHERE record_code = ? OR curfew_id = ?");
    $stmt->execute([$input['curfew_id'], $input['curfew_id']]);
    
    if ($stmt->rowCount() > 0) {
        sendResponse(true, [], 'Curfew record deleted successfully');
    } else {
        sendResponse(false, [], 'Record not found');
    }
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
