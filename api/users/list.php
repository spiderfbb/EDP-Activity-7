<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/session.php';

requireLogin();

try {
    $db = DatabaseConnection::getInstance();
    
    $stmt = $db->conn->query("
        SELECT u.user_id, u.first_name, u.last_name, u.email, u.account_status, u.role_id, r.role_name, 
               u.last_login, u.profile_photo, u.created_at, u.updated_at
        FROM users u
        JOIN roles r ON u.role_id = r.role_id
        ORDER BY u.user_id ASC
    ");
    $users = $stmt->fetchAll();
    
    sendResponse(true, ['users' => $users]);
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
