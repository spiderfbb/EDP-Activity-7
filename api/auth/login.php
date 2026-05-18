<?php
session_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/security.php';

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

$input = sanitizeInput($input);

if (empty($input['email']) || empty($input['password'])) {
    sendResponse(false, [], 'Email and password are required');
}

$email = $input['email'];
$password = $input['password'];

try {
    $db = DatabaseConnection::getInstance();
    
    // Query user with role name
    $stmt = $db->conn->prepare("
        SELECT u.*, r.role_name
        FROM users u
        JOIN roles r ON u.role_id = r.role_id
        WHERE u.email = ? AND u.account_status = 'Active'
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        sendResponse(false, [], 'Invalid email or password');
    }
    
    // Verify password
    if (!password_verify($password, $user['password_hash'])) {
        sendResponse(false, [], 'Invalid email or password');
    }
    
    // Update last login
    $stmt = $db->conn->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
    $stmt->execute([$user['user_id']]);
    
    // Set session variables
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role_id'] = $user['role_id'];
    $_SESSION['role_name'] = $user['role_name'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['last_name'] = $user['last_name'];
    
    // Remove sensitive data before sending
    unset($user['password_hash']);
    unset($user['security_answer']);
    
    sendResponse(true, ['user' => $user], 'Login successful');
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
