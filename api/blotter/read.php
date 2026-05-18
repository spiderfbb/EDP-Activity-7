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
        $stmt = $db->conn->prepare("SELECT * FROM blotter_records WHERE blotter_code = ? OR blotter_id = ?");
        $stmt->execute([$id, $id]);
        $record = $stmt->fetch();
        
        if ($record) {
            $mapped = [
                'id' => $record['blotter_code'],
                'type' => $record['complaint_type'],
                'complainant' => $record['complainant_name'],
                'respondent' => $record['respondent_name'],
                'datetime' => $record['incident_datetime'],
                'location' => $record['incident_location'],
                'narrative' => $record['narrative'],
                'status' => $record['case_status']
            ];
            sendResponse(true, ['blotter' => $mapped]);
        } else {
            sendResponse(false, [], 'Record not found');
        }
    } else {
        $stmt = $db->conn->query("SELECT * FROM blotter_records ORDER BY blotter_id DESC");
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
    }
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
