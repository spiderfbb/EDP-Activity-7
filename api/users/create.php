<?php
header('Content-Type: application/json');
require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/session.php';

requireLogin();

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['email'], $input['first_name'], $input['last_name'], $input['password'], $input['role_id'])) {
    sendResponse(false, [], 'Required fields missing.');
}

try {
    $db = DatabaseConnection::getInstance();
    
    // Check if email exists
    $stmt = $db->conn->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->execute([$input['email']]);
    if ($stmt->fetch()) {
        sendResponse(false, [], 'Email already registered.');
    }

    $password_hash = password_hash($input['password'], PASSWORD_BCRYPT);
    
    $stmt = $db->conn->prepare("
        INSERT INTO users (role_id, first_name, last_name, email, password_hash, question_id, security_answer, account_status)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $input['role_id'],
        $input['first_name'],
        $input['last_name'],
        $input['email'],
        $password_hash,
        $input['question_id'] ?? 1, // Default question if not provided
        strtolower($input['security_answer'] ?? 'barangay'), // Default answer
        $input['status'] ?? 'Active'
    ]);
    
    sendResponse(true, ['user_id' => $db->conn->lastInsertId()], 'User account created successfully.');
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
