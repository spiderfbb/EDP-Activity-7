<?php
header('Content-Type: application/json');
require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/session.php';

requireLogin();

$type = $_GET['type'] ?? '';
$from = $_GET['from'] ?? '';
$to = $_GET['to'] ?? '';

if (!$type) {
    sendResponse(false, [], 'Report type is required');
    exit;
}

try {
    $db = DatabaseConnection::getInstance();
    $conn = $db->conn;

    $data = [];
    $message = 'Report generated successfully';

    switch ($type) {
        case 'demographics':
            $stmt = $conn->query("SELECT * FROM vw_resident_demographics");
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            break;

        case 'blotter':
            $sql = "SELECT * FROM vw_blotter_case_summary";
            if ($from && $to) {
                $sql .= " WHERE incident_date BETWEEN ? AND ?";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$from, $to]);
            } else {
                $stmt = $conn->query($sql);
            }
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            break;

        case 'clearance':
            $sql = "SELECT * FROM vw_clearance_issuance_report";
            if ($from && $to) {
                $sql .= " WHERE date_issued BETWEEN ? AND ?";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$from, $to]);
            } else {
                $stmt = $conn->query($sql);
            }
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            break;

        case 'incident':
            if ($from) {
                $month = date('m', strtotime($from));
                $year = date('Y', strtotime($from));
                $stmt = $conn->prepare("CALL GenerateMonthlyIncidentReport(?, ?)");
                $stmt->execute([(int)$month, (int)$year]);
                $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                // Fetch summary totals if needed (Stored procedure returns multiple result sets)
                // But typically for front-end, we just need the first one.
            } else {
                sendResponse(false, [], 'Date filter required for monthly incident report');
                exit;
            }
            break;

        case 'curfew':
            $sql = "SELECT record_code, violator_name, violator_age, apprehension_datetime, location, action_taken, guardian_notified FROM curfew_records";
            if ($from && $to) {
                $sql .= " WHERE DATE(apprehension_datetime) BETWEEN ? AND ?";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$from, $to]);
            } else {
                $stmt = $conn->query($sql);
            }
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            break;

        case 'crime':
            $sql = "SELECT * FROM (
                        SELECT 'Blotter' as source, blotter_code as code, complaint_type as type, complainant_name as involved_party, incident_datetime, incident_location as location, case_status as status 
                        FROM blotter_records 
                        WHERE complaint_type IN ('Theft', 'Physical Injury', 'Property Damage', 'Trespassing')
                        UNION ALL
                        SELECT 'Emergency' as source, incident_code as code, incident_type as type, responders as involved_party, incident_datetime, location, incident_status as status 
                        FROM emergency_records 
                        WHERE incident_type IN ('Crime')
                    ) t WHERE 1=1";
            if ($from && $to) {
                $sql .= " AND DATE(incident_datetime) BETWEEN ? AND ?";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$from, $to]);
            } else {
                $stmt = $conn->query($sql);
            }
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            break;

        default:
            sendResponse(false, [], 'Invalid report type');
            exit;
    }

    sendResponse(true, ['reportData' => $data], $message);

} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
