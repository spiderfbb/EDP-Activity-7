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

$required_fields = ['first_name', 'last_name', 'dob', 'sex', 'purok', 'street_address', 'civil_status'];
foreach ($required_fields as $field) {
    if (empty($input[$field])) {
        sendResponse(false, [], "Field $field is required");
    }
}

try {
    $db = DatabaseConnection::getInstance();
    
    // Generate Resident Code
    $stmt = $db->conn->query("SELECT MAX(resident_id) as max_id FROM residents");
    $row = $stmt->fetch();
    $next_id = ($row['max_id'] ?? 0) + 1;
    $resident_code = 'RES-' . str_pad($next_id, 3, '0', STR_PAD_LEFT);
    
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

    $stmt = $db->conn->prepare("
        INSERT INTO residents (
            resident_code, household_id, first_name, middle_name, last_name, suffix,
            date_of_birth, sex, civil_status, partner_id, partner_name, purok, street_address, 
            occupation_status, occupation, employer_name, school_name, school_address,
            contact_number, resident_status, created_by
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $resident_code,
        $household_id,
        $input['first_name'],
        $input['middle_name'] ?? null,
        $input['last_name'],
        $input['suffix'] ?? null,
        $input['dob'],
        $input['sex'],
        $input['civil_status'],
        !empty($input['partner_id']) ? $input['partner_id'] : null,
        $input['partner_name'] ?? null,
        $input['purok'],
        $input['street_address'],
        $occ_status,
        $occupation,
        $employer_name,
        $school_name,
        $school_address,
        $input['contact_number'] ?? null,
        $input['resident_status'] ?? 'Active',
        $_SESSION['user_id']
    ]);
    
    $resident_id = $db->conn->lastInsertId();
    
    sendResponse(true, ['resident_id' => $resident_id, 'resident_code' => $resident_code], 'Resident added successfully');
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
