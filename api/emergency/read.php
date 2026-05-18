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
        $stmt = $db->conn->prepare("SELECT * FROM emergency_records WHERE incident_code = ? OR emergency_id = ?");
        $stmt->execute([$id, $id]);
        $record = $stmt->fetch();
        
        if ($record) {
            $mapped = [
                'id' => $record['incident_code'],
                'type' => $record['incident_type'],
                'datetime' => $record['incident_datetime'],
                'location' => $record['location'],
                'desc' => $record['description'],
                'responders' => $record['responders'],
                'action' => $record['action_taken'],
                'status' => $record['incident_status']
            ];
            sendResponse(true, ['emergency' => $mapped]);
        } else {
            sendResponse(false, [], 'Record not found');
        }
    } else {
        $stmt = $db->conn->query("SELECT * FROM emergency_records ORDER BY emergency_id DESC");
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
    }
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
