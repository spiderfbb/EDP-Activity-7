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
    $type = isset($_GET['type']) ? sanitizeInput($_GET['type']) : '';
    
    $query = "SELECT * FROM emergency_records WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $query .= " AND (incident_type LIKE ? OR location LIKE ? OR description LIKE ?)";
        $wildcard = "%{$search}%";
        array_push($params, $wildcard, $wildcard, $wildcard);
    }
    
    if (!empty($type)) {
        $query .= " AND incident_type = ?";
        $params[] = $type;
    }
    
    $query .= " ORDER BY emergency_id DESC";
    
    $stmt = $db->conn->prepare($query);
    $stmt->execute($params);
    $records = $stmt->fetchAll();
    
    $mapped = array_map(function($r) {
        return [
            'id' => $r['incident_code'],
            'type' => $r['incident_type'],
            'datetime' => $r['incident_datetime'],
            'location' => $r['location'],
            'desc' => $r['description'],
            'responders' => $r['responders'],
            'action' => $r['action_taken'],
            'status' => $r['incident_status']
        ];
    }, $records);
    
    sendResponse(true, ['emergencyRecords' => $mapped]);
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
