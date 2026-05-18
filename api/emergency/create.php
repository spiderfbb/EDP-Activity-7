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

$required_fields = ['type', 'datetime', 'location'];
foreach ($required_fields as $field) {
    if (empty($input[$field])) {
        sendResponse(false, [], "Field $field is required");
    }
}

try {
    $db = DatabaseConnection::getInstance();
    
    // Generate code: EMG-YYYY-XXX
    $year = date('Y');
    $stmt = $db->conn->prepare("SELECT MAX(emergency_id) as max_id FROM emergency_records");
    $stmt->execute();
    $row = $stmt->fetch();
    $next_id = ($row['max_id'] ?? 0) + 1;
    $incident_code = "EMG-$year-" . str_pad($next_id, 3, '0', STR_PAD_LEFT);
    
    $stmt = $db->conn->prepare("
        INSERT INTO emergency_records (
            incident_code, incident_type, incident_datetime, location, 
            description, responders, action_taken, incident_status, logged_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $incident_code,
        $input['type'],
        $input['datetime'],
        $input['location'],
        $input['desc'] ?? null,
        $input['responders'] ?? null,
        $input['action'] ?? null,
        $input['status'] ?? 'Ongoing',
        $_SESSION['user_id']
    ]);
    
    $emergency_id = $db->conn->lastInsertId();
    
    sendResponse(true, ['emergency_id' => $emergency_id, 'incident_code' => $incident_code], 'Emergency logged');
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
