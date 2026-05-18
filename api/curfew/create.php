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
if (!$input) { $input = $_POST; }
$input = sanitizeInput($input);

$required_fields = ['name', 'datetime', 'location', 'action'];
foreach ($required_fields as $field) {
    if (empty($input[$field])) {
        sendResponse(false, [], "Field $field is required");
    }
}

try {
    $db = DatabaseConnection::getInstance();
    
    $year = date('Y');
    $stmt = $db->conn->prepare("SELECT MAX(curfew_id) as max_id FROM curfew_records");
    $stmt->execute();
    $row = $stmt->fetch();
    $next_id = ($row['max_id'] ?? 0) + 1;
    $record_code = "CRF-$year-" . str_pad($next_id, 3, '0', STR_PAD_LEFT);
    
    $resident_id = null;
    $stmt = $db->conn->prepare("SELECT resident_id FROM residents WHERE CONCAT(first_name, ' ', last_name) = ? LIMIT 1");
    $stmt->execute([$input['name']]);
    if ($res = $stmt->fetch()) {
        $resident_id = $res['resident_id'];
    }
    
    $stmt = $db->conn->prepare("
        INSERT INTO curfew_records (
            record_code, violator_name, resident_id, violator_age, 
            apprehension_datetime, location, action_taken, guardian_notified, logged_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $record_code,
        $input['name'],
        $resident_id,
        $input['age'] ?? 0,
        $input['datetime'],
        $input['location'],
        $input['action'],
        $input['guardian'] ?? 'No',
        $_SESSION['user_id']
    ]);
    
    $curfew_id = $db->conn->lastInsertId();
    
    sendResponse(true, ['curfew_id' => $curfew_id, 'record_code' => $record_code], 'Curfew record logged');
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
