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
if (!$input) {
    $input = $_POST;
}

$input = sanitizeInput($input);

if (empty($input['official_id'])) {
    sendResponse(false, [], "Official ID is required");
}

try {
    $db = DatabaseConnection::getInstance();
    
    $official_id = $input['official_id'];

    // Verify official exists
    $stmtOfficial = $db->conn->prepare("SELECT * FROM barangay_officials WHERE official_id = ?");
    $stmtOfficial->execute([$official_id]);
    $official = $stmtOfficial->fetch();
    if (!$official) {
        sendResponse(false, [], "Barangay Official record not found.");
    }

    // Delete barangay_officials
    $stmtDelete = $db->conn->prepare("DELETE FROM barangay_officials WHERE official_id = ?");
    $result = $stmtDelete->execute([$official_id]);
    
    if ($result) {
        sendResponse(true, [], 'Barangay Official deleted successfully.');
    } else {
        sendResponse(false, [], 'Failed to delete Barangay Official.');
    }

} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
