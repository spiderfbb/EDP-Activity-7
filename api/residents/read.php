<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/session.php';

requireLogin();

try {
    $db = DatabaseConnection::getInstance();
    
    if (isset($_GET['id'])) {
        $id = $_GET['id'];
        
        $stmt = $db->conn->prepare("
            SELECT r.*, 
                   TRIM(REGEXP_REPLACE(CONCAT(r.first_name, ' ', COALESCE(r.middle_name, ''), ' ', r.last_name, ' ', COALESCE(r.suffix, '')), ' +', ' ')) as name,
                   GetResidentAge(r.date_of_birth) AS age,
                   h.household_code
            FROM residents r
            LEFT JOIN households h ON r.household_id = h.household_id
            WHERE r.resident_code = ? OR r.resident_id = ?
        ");
        $stmt->execute([$id, $id]);
        $resident = $stmt->fetch();
        
        if ($resident) {
            $resident['id'] = $resident['resident_code'];
            $resident['db_id'] = $resident['resident_id'];
            $resident['dob'] = $resident['date_of_birth'];
            $resident['address'] = $resident['street_address'];
            $resident['civil'] = $resident['civil_status'];
            $resident['contact'] = $resident['contact_number'];
            $resident['hhid'] = $resident['household_code'] ?? 'N/A';
            $resident['status'] = $resident['resident_status'];
            
            sendResponse(true, ['resident' => $resident]);
        } else {
            sendResponse(false, [], 'Resident not found');
        }
    } else {
        $stmt = $db->conn->query("
            SELECT r.*, 
                   TRIM(REGEXP_REPLACE(CONCAT(r.first_name, ' ', COALESCE(r.middle_name, ''), ' ', r.last_name, ' ', COALESCE(r.suffix, '')), ' +', ' ')) as name,
                   GetResidentAge(r.date_of_birth) AS age,
                   h.household_code
            FROM residents r
            LEFT JOIN households h ON r.household_id = h.household_id
            ORDER BY r.resident_id DESC
        ");
        $residents = $stmt->fetchAll();
        
        $mapped_residents = array_map(function($r) {
            return [
                'id' => $r['resident_code'],
                'db_id' => $r['resident_id'],
                'name' => $r['name'],
                'first_name' => $r['first_name'],
                'middle_name' => $r['middle_name'],
                'last_name' => $r['last_name'],
                'suffix' => $r['suffix'],
                'dob' => $r['date_of_birth'],
                'age' => $r['age'],
                'sex' => $r['sex'],
                'purok' => $r['purok'],
                'address' => $r['street_address'],
                'civil' => $r['civil_status'],
                'partner_id' => $r['partner_id'],
                'partner_name' => $r['partner_name'],
                'occupation_status' => $r['occupation_status'],
                'occupation' => $r['occupation'],
                'employer_name' => $r['employer_name'],
                'school_name' => $r['school_name'],
                'school_address' => $r['school_address'],
                'contact' => $r['contact_number'],
                'hhid' => $r['household_code'] ?? 'N/A',
                'status' => $r['resident_status']
            ];
        }, $residents);
        
        sendResponse(true, ['residents' => $mapped_residents]);
    }
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
