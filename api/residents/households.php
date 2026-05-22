<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/session.php';

requireLogin();

try {
    $db = DatabaseConnection::getInstance();
    
    // Fetch households and dynamically count members to ensure consistency
    $stmt = $db->conn->query("
        SELECT h.household_id, h.household_code, h.purok, h.street_address, 
               h.household_head, h.notes, h.created_at,
               COALESCE((SELECT COUNT(*) FROM residents r WHERE r.household_id = h.household_id), h.member_count) as member_count
        FROM households h 
        ORDER BY h.household_code ASC
    ");
    $households = $stmt->fetchAll();
    
    sendResponse(true, ['households' => $households]);
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
