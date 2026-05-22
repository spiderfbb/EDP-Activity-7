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
        
        // Fetch detailed curfew violation
        $stmt = $db->conn->prepare("
            SELECT cv.* 
            FROM curfew_violations cv 
            WHERE cv.violation_code = ? OR cv.id = ?
        ");
        $stmt->execute([$id, $id]);
        $record = $stmt->fetch();
        
        if ($record) {
            // Fetch all violators for this violation
            $stmtV = $db->conn->prepare("
                SELECT cvi.*, r.resident_code 
                FROM curfew_violators cvi 
                LEFT JOIN residents r ON cvi.resident_id = r.resident_id 
                WHERE cvi.violation_id = ?
            ");
            $stmtV->execute([$record['id']]);
            $violators = $stmtV->fetchAll();
            
            $mapped_violators = array_map(function($v) {
                return [
                    'id' => $v['id'],
                    'person_type' => $v['person_type'],
                    'resident_id' => $v['resident_id'],
                    'resident_code' => $v['resident_code'],
                    'full_name' => $v['full_name'],
                    'contact_number' => $v['contact_number'],
                    'address' => $v['address']
                ];
            }, $violators);
            
            $mapped = [
                'id' => $record['violation_code'],
                'db_id' => $record['id'],
                'datetime' => $record['violation_date'],
                'location' => $record['location'],
                'type' => $record['violation_type'],
                'description' => $record['description'],
                'status' => $record['status'],
                'violators' => $mapped_violators
            ];
            
            sendResponse(true, ['curfew' => $mapped]);
        } else {
            sendResponse(false, [], 'Record not found');
        }
    } else {
        // Query listing and aggregate violator names
        $stmt = $db->conn->query("
            SELECT cv.*, 
                   COALESCE(
                       (SELECT GROUP_CONCAT(cvi.full_name SEPARATOR ', ') 
                        FROM curfew_violators cvi 
                        WHERE cvi.violation_id = cv.id), 
                       'No Violators Listed'
                   ) AS violator_names
            FROM curfew_violations cv 
            ORDER BY cv.id DESC
        ");
        $records = $stmt->fetchAll();
        
        $mapped = array_map(function($r) {
            return [
                'id' => $r['violation_code'],
                'db_id' => $r['id'],
                'name' => $r['violator_names'],
                'datetime' => $r['violation_date'],
                'location' => $r['location'],
                'type' => $r['violation_type'],
                'description' => $r['description'],
                'status' => $r['status']
            ];
        }, $records);
        
        sendResponse(true, ['curfewRecords' => $mapped]);
    }
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
