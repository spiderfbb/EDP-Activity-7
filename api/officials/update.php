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
if (!$input) {
    $input = $_POST;
}

$input = sanitizeInput($input);

$required_fields = ['official_id', 'resident_id', 'position'];
foreach ($required_fields as $field) {
    if (empty($input[$field])) {
        sendResponse(false, [], "Field $field is required");
    }
}

try {
    $db = DatabaseConnection::getInstance();
    
    $official_id = $input['official_id'];
    $resident_id = $input['resident_id'];
    $position = $input['position'];
    $contact_number = !empty($input['contact_number']) ? $input['contact_number'] : null;
    $status = !empty($input['status']) ? $input['status'] : 'Active';

    // Verify official exists
    $stmtOfficial = $db->conn->prepare("SELECT * FROM barangay_officials WHERE official_id = ?");
    $stmtOfficial->execute([$official_id]);
    $official = $stmtOfficial->fetch();
    if (!$official) {
        sendResponse(false, [], "Barangay Official record not found.");
    }

    // Verify resident exists
    $stmt = $db->conn->prepare("
        SELECT first_name, middle_name, last_name, suffix, contact_number as res_contact
        FROM residents 
        WHERE resident_id = ?
    ");
    $stmt->execute([$resident_id]);
    $resident = $stmt->fetch();
    
    if (!$resident) {
        sendResponse(false, [], "Resident not found.");
    }

    // Check if resident is already an official and it's NOT this official_id
    $stmtCheck = $db->conn->prepare("SELECT COUNT(*) FROM barangay_officials WHERE resident_id = ? AND status = 'Active' AND official_id != ?");
    $stmtCheck->execute([$resident_id, $official_id]);
    if ($stmtCheck->fetchColumn() > 0) {
        sendResponse(false, [], "This resident is already registered as another active Barangay Official.");
    }

    // Format full name
    $nameParts = array_filter([
        $resident['first_name'],
        $resident['middle_name'],
        $resident['last_name'],
        $resident['suffix']
    ]);
    $full_name = implode(' ', $nameParts);
    $full_name = preg_replace('/\s+/', ' ', trim($full_name));

    if (empty($contact_number)) {
        $contact_number = $resident['res_contact'];
    }

    // Update barangay_officials
    $stmtUpdate = $db->conn->prepare("
        UPDATE barangay_officials 
        SET resident_id = ?, full_name = ?, position = ?, contact_number = ?, status = ?
        WHERE official_id = ?
    ");
    $result = $stmtUpdate->execute([$resident_id, $full_name, $position, $contact_number, $status, $official_id]);
    
    if ($result) {
        sendResponse(true, [], 'Barangay Official updated successfully.');
    } else {
        sendResponse(false, [], 'Failed to update Barangay Official.');
    }

} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
