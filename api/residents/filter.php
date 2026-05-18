<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/security.php';
require_once '../../utils/session.php';

requireLogin();

try {
    $db = DatabaseConnection::getInstance();
    
    $search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
    $purok = isset($_GET['purok']) ? sanitizeInput($_GET['purok']) : '';
    $status = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';
    $age_group = isset($_GET['age_group']) ? sanitizeInput($_GET['age_group']) : '';
    
    $query = "
        SELECT r.*, 
               TRIM(REGEXP_REPLACE(CONCAT(r.first_name, ' ', COALESCE(r.middle_name, ''), ' ', r.last_name, ' ', COALESCE(r.suffix, '')), ' +', ' ')) as name,
               GetResidentAge(r.date_of_birth) AS age,
               h.household_code
        FROM residents r
        LEFT JOIN households h ON r.household_id = h.household_id
        WHERE 1=1
    ";
    
    $params = [];
    
    if (!empty($search)) {
        $query .= " AND (r.first_name LIKE ? OR r.last_name LIKE ? OR r.street_address LIKE ? OR r.contact_number LIKE ?)";
        $wildcard = "%{$search}%";
        array_push($params, $wildcard, $wildcard, $wildcard, $wildcard);
    }
    
    if (!empty($purok)) {
        $query .= " AND r.purok = ?";
        $params[] = $purok;
    }
    
    if (!empty($status)) {
        $query .= " AND r.resident_status = ?";
        $params[] = $status;
    }
    
    if (!empty($age_group)) {
        if (strpos($age_group, 'Minor') !== false) {
            $query .= " AND GetResidentAge(r.date_of_birth) < 18";
        } elseif (strpos($age_group, 'Adult') !== false) {
            $query .= " AND GetResidentAge(r.date_of_birth) BETWEEN 18 AND 59";
        } elseif (strpos($age_group, 'Senior') !== false) {
            $query .= " AND GetResidentAge(r.date_of_birth) >= 60";
        }
    }
    
    $query .= " ORDER BY r.resident_id DESC";
    
    $stmt = $db->conn->prepare($query);
    $stmt->execute($params);
    $residents = $stmt->fetchAll();
    
    $mapped_residents = array_map(function($r) {
        return [
            'id' => $r['resident_code'],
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
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
