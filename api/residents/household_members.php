<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/session.php';

requireLogin();

if (empty($_GET['household_id'])) {
    sendResponse(false, [], 'Household ID is required');
}

try {
    $db = DatabaseConnection::getInstance();
    $stmt = $db->conn->prepare("
        SELECT r.resident_id, r.resident_code, 
               TRIM(REGEXP_REPLACE(CONCAT(r.first_name, ' ', COALESCE(r.middle_name, ''), ' ', r.last_name, ' ', COALESCE(r.suffix, '')), ' +', ' ')) as name, 
               r.dob, r.sex, r.civil_status, r.contact_number, r.status
        FROM residents r
        WHERE r.household_id = ?
        ORDER BY r.first_name ASC
    ");
    $stmt->execute([$_GET['household_id']]);
    $members = $stmt->fetchAll();
    
    // Format response to match expected UI mapping
    $mapped = array_map(function($m) {
        return [
            'db_id' => $m['resident_id'],
            'id' => $m['resident_code'],
            'name' => $m['name'],
            'dob' => $m['dob'],
            'sex' => $m['sex'],
            'civil' => $m['civil_status'],
            'contact' => $m['contact_number'],
            'status' => $m['status']
        ];
    }, $members);
    
    sendResponse(true, ['members' => $mapped]);
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
