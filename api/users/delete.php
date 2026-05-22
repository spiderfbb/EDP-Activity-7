<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/security.php';
require_once '../../utils/session.php';

requireLogin();

// Only Barangay Admin (role_id = 1) can delete system users
if (intval($_SESSION['role_id']) !== 1) {
    sendResponse(false, [], 'Unauthorized. Administrative privileges required.');
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

$input = sanitizeInput($input);

if (empty($input['user_id'])) {
    sendResponse(false, [], "User ID is required.");
}

$user_id = intval($input['user_id']);

// Do not allow self-deletion
if ($user_id === intval($_SESSION['user_id'])) {
    sendResponse(false, [], "Self-deletion is not permitted. You cannot delete the account you are currently logged in with.");
}

try {
    $db = DatabaseConnection::getInstance();

    // Fetch existing user data for logging
    $stmtUser = $db->conn->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmtUser->execute([$user_id]);
    $existing = $stmtUser->fetch();
    
    if (!$existing) {
        sendResponse(false, [], "User account not found.");
    }

    // Delete user
    $stmtDelete = $db->conn->prepare("DELETE FROM users WHERE user_id = ?");
    $result = $stmtDelete->execute([$user_id]);

    if ($result) {
        // Insert into audit logs
        $stmtLog = $db->conn->prepare("
            INSERT INTO audit_logs (table_name, record_id, action_type, changed_by, old_values, description, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $desc = "Deleted system user account: {$existing['first_name']} {$existing['last_name']} (#{$user_id})";
        
        $oldData = [
            'first_name' => $existing['first_name'],
            'last_name' => $existing['last_name'],
            'email' => $existing['email'],
            'role_id' => intval($existing['role_id']),
            'account_status' => $existing['account_status']
        ];

        $stmtLog->execute([
            'users', 
            $user_id, 
            'DELETE', 
            $_SESSION['user_id'], 
            json_encode($oldData), 
            $desc, 
            $ip
        ]);

        sendResponse(true, [], 'User account deleted successfully.');
    } else {
        sendResponse(false, [], 'Failed to delete user account.');
    }

} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
