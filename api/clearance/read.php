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
        $stmt = $db->conn->prepare("SELECT * FROM clearances WHERE control_number = ? OR clearance_id = ?");
        $stmt->execute([$id, $id]);
        $record = $stmt->fetch();
        
        if ($record) {
            $mapped = [
                'id' => $record['control_number'],
                'requestor' => $record['requestor_name'],
                'type' => $record['document_type'],
                'purpose' => $record['purpose'],
                'date' => $record['date_issued'],
                'fee' => (float)$record['fee_amount'],
                'status' => $record['clearance_status'],

            ];
            sendResponse(true, ['clearance' => $mapped]);
        } else {
            sendResponse(false, [], 'Record not found');
        }
    } else {
        $stmt = $db->conn->query("SELECT * FROM clearances ORDER BY clearance_id DESC");
        $records = $stmt->fetchAll();
        
        $mapped = array_map(function($c) {
            return [
                'id' => $c['control_number'],
                'requestor' => $c['requestor_name'],
                'type' => $c['document_type'],
                'purpose' => $c['purpose'],
                'date' => $c['date_issued'],
                'fee' => (float)$c['fee_amount'],
                'status' => $c['clearance_status'],

            ];
        }, $records);
        
        sendResponse(true, ['clearanceRecords' => $mapped]);
    }
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
