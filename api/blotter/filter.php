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
    $status = isset($_GET['status']) ? sanitizeInput($_GET['status']) : '';
    
    $query = "SELECT * FROM blotter_records WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $query .= " AND (complainant_name LIKE ? OR respondent_name LIKE ? OR complaint_type LIKE ? OR incident_location LIKE ?)";
        $wildcard = "%{$search}%";
        array_push($params, $wildcard, $wildcard, $wildcard, $wildcard);
    }
    
    if (!empty($type)) {
        $query .= " AND complaint_type = ?";
        $params[] = $type;
    }
    
    if (!empty($status)) {
        $query .= " AND case_status = ?";
        $params[] = $status;
    }
    
    $query .= " ORDER BY blotter_id DESC";
    
    $stmt = $db->conn->prepare($query);
    $stmt->execute($params);
    $records = $stmt->fetchAll();
    
    $mapped = array_map(function($r) {
        return [
            'id' => $r['blotter_code'],
            'type' => $r['complaint_type'],
            'complainant' => $r['complainant_name'],
            'respondent' => $r['respondent_name'],
            'datetime' => $r['incident_datetime'],
            'location' => $r['incident_location'],
            'narrative' => $r['narrative'],
            'status' => $r['case_status']
        ];
    }, $records);
    
    sendResponse(true, ['blotterRecords' => $mapped]);
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
