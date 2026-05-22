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
        
        // Fetch detailed incident report
        $stmt = $db->conn->prepare("
            SELECT ir.*, bo.full_name AS assigned_officer_name, bo.position AS assigned_officer_position 
            FROM incident_reports ir 
            LEFT JOIN barangay_officials bo ON ir.assigned_officer = bo.official_id 
            WHERE ir.case_id = ? OR ir.id = ?
        ");
        $stmt->execute([$id, $id]);
        $record = $stmt->fetch();
        
        if ($record) {
            // Fetch all participants
            $stmtP = $db->conn->prepare("
                SELECT ip.*, r.resident_code 
                FROM incident_participants ip 
                LEFT JOIN residents r ON ip.resident_id = r.resident_id 
                WHERE ip.incident_id = ?
            ");
            $stmtP->execute([$record['id']]);
            $participants = $stmtP->fetchAll();
            
            $mapped_participants = array_map(function($p) {
                return [
                    'id' => $p['id'],
                    'role' => $p['role'],
                    'person_type' => $p['person_type'],
                    'resident_id' => $p['resident_id'],
                    'resident_code' => $p['resident_code'],
                    'official_id' => $p['official_id'],
                    'full_name' => $p['full_name'],
                    'contact_number' => $p['contact_number'],
                    'address' => $p['address'],
                    'notes' => $p['notes']
                ];
            }, $participants);
            
            $mapped = [
                'id' => $record['case_id'],
                'db_id' => $record['id'],
                'type' => $record['incident_type'],
                'description' => $record['description'],
                'location' => $record['location'],
                'date_reported' => $record['date_reported'],
                'incident_date' => $record['incident_date'],
                'status' => $record['status'],
                'severity' => $record['severity'],
                'assigned_officer' => $record['assigned_officer'],
                'assigned_officer_name' => $record['assigned_officer_name'],
                'participants' => $mapped_participants
            ];
            
            sendResponse(true, ['blotter' => $mapped]);
        } else {
            sendResponse(false, [], 'Record not found');
        }
    } else {
        // Query listing from the backward-compatible blotter_records VIEW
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
