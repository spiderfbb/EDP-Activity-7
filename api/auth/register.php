<?php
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

$required_fields = ['first_name', 'last_name', 'email', 'password', 'question_id', 'security_answer'];
foreach ($required_fields as $field) {
    if (empty($input[$field])) {
        sendResponse(false, [], "Field $field is required");
    }
}

$first_name = $input['first_name'];
$last_name = $input['last_name'];
$email = $input['email'];
$password = $input['password'];
$question_id = $input['question_id']; // This receives 'pet', 'school', etc from frontend
$security_answer = strtolower(trim($input['security_answer']));

if (!validateEmail($email)) {
    sendResponse(false, [], 'Invalid email format');
}

if (strlen($password) < 8) {
    sendResponse(false, [], 'Password must be at least 8 characters');
}

try {
    $db = DatabaseConnection::getInstance();
    
    // Check if email exists
    $stmt = $db->conn->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        sendResponse(false, [], 'Email is already registered');
    }
    
    // Check if question exists by key
    $stmt = $db->conn->prepare("SELECT question_id FROM security_questions WHERE question_key = ?");
    $stmt->execute([$question_id]);
    $q_res = $stmt->fetch();
    
    if ($q_res) {
        $real_question_id = $q_res['question_id'];
    } else {
        // Fallback if invalid key
        $real_question_id = 1;
    }
    
    $password_hash = password_hash($password, PASSWORD_BCRYPT);
    
    $stmt = $db->conn->prepare("
        INSERT INTO users (role_id, first_name, last_name, email, password_hash, question_id, security_answer, account_status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'Active')
    ");
    
    // Role 4 = Barangay Admin (default for registration)
    $stmt->execute([
        4, 
        $first_name, 
        $last_name, 
        $email, 
        $password_hash, 
        $real_question_id, 
        $security_answer
    ]);
    
    sendResponse(true, [], 'Registration successful');
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
