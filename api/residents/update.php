<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: PUT');

require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/security.php';
require_once '../../utils/session.php';

requireLogin();

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    sendResponse(false, [], "Invalid JSON input");
}

$input = sanitizeInput($input);

if (empty($input['resident_id'])) {
    sendResponse(false, [], "Resident ID is required");
}

try {
    $db = DatabaseConnection::getInstance();
    
    if (isset($input['first_name'])) {
        $stmt = $db->conn->prepare("UPDATE residents SET 
            first_name = ?, middle_name = ?, last_name = ?, suffix = ?, date_of_birth = ?, sex = ?, purok = ?, 
            street_address = ?, civil_status = ?, partner_id = ?, partner_name = ?, occupation_status = ?, occupation = ?, 
            employer_name = ?, school_name = ?, school_address = ?, contact_number = ?, 
            household_id = ?, resident_status = ? 
            WHERE resident_code = ? OR resident_id = ?");
            
        $stmt->execute([
            $input['first_name'], $input['middle_name'] ?? null, $input['last_name'], $input['suffix'] ?? null, 
            $input['dob'], $input['sex'], $input['purok'], $input['street_address'] ?? null, $input['civil_status'], 
            !empty($input['partner_id']) ? $input['partner_id'] : null, $input['partner_name'] ?? null,
            $input['occupation_status'] ?? 'Unemployed', $input['occupation'] ?? null,
            $input['employer_name'] ?? null, $input['school_name'] ?? null, $input['school_address'] ?? null,
            $input['contact_number'] ?? null, $input['household_id'], $input['resident_status'],
            $input['resident_id'], $input['resident_id']
        ]);
    } else if (isset($input['resident_status'])) {
        $stmt = $db->conn->prepare("UPDATE residents SET resident_status = ? WHERE resident_code = ? OR resident_id = ?");
        $stmt->execute([$input['resident_status'], $input['resident_id'], $input['resident_id']]);
    } else {
        sendResponse(false, [], "No fields to update");
    }
    
    if ($stmt->rowCount() > 0) {
        sendResponse(true, [], 'Resident updated successfully');
    } else {
        sendResponse(true, [], 'No changes made to resident');
    }
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
