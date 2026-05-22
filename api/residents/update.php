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
        $household_id = null;
        if (!empty($input['household_id'])) {
            $trimmed_hh = trim($input['household_id']);
            $upper_hh = strtoupper($trimmed_hh);
            if ($upper_hh !== 'HH-NEW' && $upper_hh !== 'N/A' && $upper_hh !== 'NONE') {
                $stmt = $db->conn->prepare("SELECT household_id FROM households WHERE household_code = ? OR household_id = ?");
                $stmt->execute([$trimmed_hh, $trimmed_hh]);
                $hh = $stmt->fetch();
                if ($hh) {
                    $household_id = $hh['household_id'];
                } else {
                    sendResponse(false, [], "Household '" . $trimmed_hh . "' does not exist. Please create it first or use 'N/A' for no household.");
                }
            }
        }

        // Clean employment/school fields based on occupation_status
        $occ_status = $input['occupation_status'] ?? 'Unemployed';
        $occupation = null;
        $employer_name = null;
        $school_name = null;
        $school_address = null;

        if ($occ_status === 'Employed' || $occ_status === 'Self-Employed') {
            $occupation = !empty($input['occupation']) ? $input['occupation'] : null;
            $employer_name = !empty($input['employer_name']) ? $input['employer_name'] : null;
        } else if ($occ_status === 'Student') {
            $school_name = !empty($input['school_name']) ? $input['school_name'] : null;
            $school_address = !empty($input['school_address']) ? $input['school_address'] : null;
        } else if ($occ_status === 'Other') {
            $occupation = !empty($input['occupation']) ? $input['occupation'] : null;
        }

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
            $occ_status, $occupation,
            $employer_name, $school_name, $school_address,
            $input['contact_number'] ?? null, $household_id, $input['resident_status'],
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
