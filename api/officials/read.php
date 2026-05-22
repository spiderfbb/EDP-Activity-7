<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/session.php';

requireLogin();

try {
    $db = DatabaseConnection::getInstance();
    
    $stmt = $db->conn->query("SELECT * FROM barangay_officials ORDER BY FIELD(status, 'Active', 'Inactive'), position ASC, full_name ASC");
    $officials = $stmt->fetchAll();
    
    sendResponse(true, ['officials' => $officials]);
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
