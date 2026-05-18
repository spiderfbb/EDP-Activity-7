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
    
    $query = "SELECT * FROM clearances WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $query .= " AND (requestor_name LIKE ? OR document_type LIKE ?)";
        $wildcard = "%{$search}%";
        array_push($params, $wildcard, $wildcard);
    }
    
    if (!empty($type)) {
        $query .= " AND document_type = ?";
        $params[] = $type;
    }
    
    if (!empty($status)) {
        $query .= " AND clearance_status = ?";
        $params[] = $status;
    }
    
    $query .= " ORDER BY clearance_id DESC";
    
    $stmt = $db->conn->prepare($query);
    $stmt->execute($params);
    $records = $stmt->fetchAll();
    
    $mapped = array_map(function($c) {
        return [
            'id' => $c['control_number'],
            'requestor' => $c['requestor_name'],
            'type' => $c['document_type'],
            'purpose' => $c['purpose'],
            'date' => $c['date_issued'],
            'fee' => (float)$c['fee_amount'],
            'status' => $c['clearance_status']
        ];
    }, $records);
    
    sendResponse(true, ['clearanceRecords' => $mapped]);
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
