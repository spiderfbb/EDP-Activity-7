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
        $stmt = $db->conn->prepare("SELECT * FROM curfew_records WHERE record_code = ? OR curfew_id = ?");
        $stmt->execute([$id, $id]);
        $record = $stmt->fetch();
        
        if ($record) {
            $mapped = [
                'id' => $record['record_code'],
                'name' => $record['violator_name'],
                'age' => $record['violator_age'],
                'datetime' => $record['apprehension_datetime'],
                'location' => $record['location'],
                'action' => $record['action_taken'],
                'guardian' => $record['guardian_notified']
            ];
            sendResponse(true, ['curfew' => $mapped]);
        } else {
            sendResponse(false, [], 'Record not found');
        }
    } else {
        $stmt = $db->conn->query("SELECT * FROM curfew_records ORDER BY curfew_id DESC");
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
    }
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
