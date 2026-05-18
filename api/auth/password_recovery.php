<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/security.php';

date_default_timezone_set('Asia/Manila');

$step = isset($_GET['step']) ? (int)$_GET['step'] : 0;

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}
$input = sanitizeInput($input);

if ($step < 1 || $step > 3) {
    sendResponse(false, [], 'Invalid recovery step');
}

try {
    $db = DatabaseConnection::getInstance();
    
    if ($step === 1) {
        if (empty($input['email'])) {
            sendResponse(false, [], 'Email is required');
        }
        
        $email = $input['email'];
        
        $stmt = $db->conn->prepare("
            SELECT u.user_id, sq.question_text 
            FROM users u
            JOIN security_questions sq ON u.question_id = sq.question_id
            WHERE u.email = ? AND u.account_status = 'Active'
        ");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            sendResponse(false, [], 'Email not found in the system');
        }
        
        sendResponse(true, ['question_text' => $user['question_text']], 'Email verified');
        
    } elseif ($step === 2) {
        if (empty($input['email']) || empty($input['answer'])) {
            sendResponse(false, [], 'Email and answer are required');
        }
        
        $email = $input['email'];
        $answer = strtolower(trim($input['answer']));
        
        $stmt = $db->conn->prepare("SELECT user_id, security_answer FROM users WHERE email = ? AND account_status = 'Active'");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user || $user['security_answer'] !== $answer) {
            sendResponse(false, [], 'Incorrect answer. Please try again.');
        }
        
        // Generate a token
        $token = bin2hex(random_bytes(32));
        $token_hash = hash('sha256', $token);
        
        $expires = new DateTime();
        $expires->modify('+30 minutes');
        
        $stmt = $db->conn->prepare("
            INSERT INTO password_recovery_tokens (user_id, token_hash, step_reached, expires_at)
            VALUES (?, ?, 2, ?)
        ");
        $stmt->execute([$user['user_id'], $token_hash, $expires->format('Y-m-d H:i:s')]);
        
        sendResponse(true, ['recovery_token' => $token], 'Answer verified');
        
    } elseif ($step === 3) {
        if (empty($input['email']) || empty($input['new_password']) || empty($input['token'])) {
            sendResponse(false, [], 'Email, new password, and token are required');
        }
        
        $email = $input['email'];
        $new_password = $input['new_password'];
        $token_hash = hash('sha256', $input['token']);
        
        if (strlen($new_password) < 8) {
            sendResponse(false, [], 'Password must be at least 8 characters');
        }
        
        $stmt = $db->conn->prepare("SELECT user_id FROM users WHERE email = ? AND account_status = 'Active'");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            sendResponse(false, [], 'Invalid user');
        }
        
        // Validate token
        $current_time = date('Y-m-d H:i:s');
        $stmt = $db->conn->prepare("
            SELECT token_id 
            FROM password_recovery_tokens 
            WHERE user_id = ? AND token_hash = ? AND is_used = 0 AND expires_at > ?
        ");
        $stmt->execute([$user['user_id'], $token_hash, $current_time]);
        $token_record = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$token_record) {
            sendResponse(false, [], 'Invalid or expired recovery token');
        }
        
        // Update password
        $password_hash = password_hash($new_password, PASSWORD_BCRYPT);
        $stmt = $db->conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
        $stmt->execute([$password_hash, $user['user_id']]);
        
        // Mark token as used
        $stmt = $db->conn->prepare("UPDATE password_recovery_tokens SET is_used = 1, step_reached = 3 WHERE token_id = ?");
        $stmt->execute([$token_record['token_id']]);
        
        sendResponse(true, [], 'Password reset successfully');
    }
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
