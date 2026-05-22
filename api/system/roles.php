<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/session.php';

requireLogin();

try {
    $db = DatabaseConnection::getInstance();
    
    $stmt = $db->conn->query("SELECT role_id, role_name, role_description, permissions FROM roles ORDER BY role_id ASC");
    $roles = $stmt->fetchAll();
    
    sendResponse(true, ['roles' => $roles]);
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
