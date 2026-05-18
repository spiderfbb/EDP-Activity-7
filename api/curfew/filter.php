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
    
    $query = "SELECT * FROM curfew_records WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $query .= " AND (violator_name LIKE ? OR location LIKE ?)";
        $wildcard = "%{$search}%";
        array_push($params, $wildcard, $wildcard);
    }
    
    $query .= " ORDER BY curfew_id DESC";
    
    $stmt = $db->conn->prepare($query);
    $stmt->execute($params);
    $records = $stmt->fetchAll();
    
    $mapped = array_map(function($r) {
        return [
            'id' => $r['record_code'],
            'name' => $r['violator_name'],
            'age' => $r['violator_age'],
            'datetime' => $r['apprehension_datetime'],
            'location' => $r['location'],
            'action' => $r['action_taken'],
            'guardian' => $r['guardian_notified']
        ];
    }, $records);
    
    sendResponse(true, ['curfewRecords' => $mapped]);
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
