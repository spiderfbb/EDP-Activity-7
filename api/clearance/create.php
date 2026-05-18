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

$required_fields = ['requestor', 'purpose', 'type'];
foreach ($required_fields as $field) {
    if (empty($input[$field])) {
        sendResponse(false, [], "Field $field is required");
    }
}

try {
    $db = DatabaseConnection::getInstance();
    
    // Generate code: CLR-YYYY-XXXX (starts at 0089)
    $year = date('Y');
    $stmt = $db->conn->query("SELECT MAX(clearance_id) as max_id FROM clearances");
    $row = $stmt->fetch();
    $next_id = ($row['max_id'] ?? 88) + 1;
    $control_number = "CLR-$year-" . str_pad($next_id, 4, '0', STR_PAD_LEFT);
    
    $resident_id = null;
    $stmt = $db->conn->prepare("SELECT resident_id FROM residents WHERE CONCAT(first_name, ' ', last_name) = ? LIMIT 1");
    $stmt->execute([$input['requestor']]);
    if ($res = $stmt->fetch()) {
        $resident_id = $res['resident_id'];
    }
    
    $date_issued = !empty($input['date']) ? $input['date'] : date('Y-m-d');
    $fee = isset($input['fee']) ? (float)$input['fee'] : 0.00;
    $status = !empty($input['status']) ? $input['status'] : 'Pending';
    
    $stmt = $db->conn->prepare("
        INSERT INTO clearances (
            control_number, resident_id, requestor_name, document_type, 
            purpose, date_issued, fee_amount, clearance_status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $control_number,
        $resident_id,
        $input['requestor'],
        $input['type'],
        $input['purpose'],
        $date_issued,
        $fee,
        $status
    ]);
    
    $clearance_id = $db->conn->lastInsertId();
    
    sendResponse(true, ['clearance_id' => $clearance_id, 'control_number' => $control_number], 'Clearance generated');
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
