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

$required_fields = ['type', 'complainant', 'respondent', 'datetime', 'location'];
foreach ($required_fields as $field) {
    if (empty($input[$field])) {
        sendResponse(false, [], "Field $field is required");
    }
}

try {
    $db = DatabaseConnection::getInstance();
    
    // Generate code: BLT-YYYY-XXX
    $year = date('Y');
    $stmt = $db->conn->prepare("SELECT MAX(blotter_id) as max_id FROM blotter_records");
    $stmt->execute();
    $row = $stmt->fetch();
    $next_id = ($row['max_id'] ?? 0) + 1;
    $blotter_code = "BLT-$year-" . str_pad($next_id, 3, '0', STR_PAD_LEFT);
    
    $stmt = $db->conn->prepare("
        INSERT INTO blotter_records (
            blotter_code, complaint_type, complainant_name, respondent_name, 
            incident_datetime, incident_location, narrative, case_status, filed_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $blotter_code,
        $input['type'],
        $input['complainant'],
        $input['respondent'],
        $input['datetime'],
        $input['location'],
        $input['narrative'] ?? null,
        $input['status'] ?? 'Active',
        $_SESSION['user_id']
    ]);
    
    $blotter_id = $db->conn->lastInsertId();
    
    sendResponse(true, ['blotter_id' => $blotter_id, 'blotter_code' => $blotter_code], 'Blotter record created');
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
