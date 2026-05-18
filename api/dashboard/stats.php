<?php
header('Content-Type: application/json');
require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/session.php';

requireLogin();

try {
    $db = DatabaseConnection::getInstance();
    $conn = $db->conn;

    // Helper for trend calculation (last 7 days vs previous 7 days)
    function getTrend($conn, $table, $dateColumn, $extraWhere = '') {
        $now = date('Y-m-d H:i:s');
        $week1_start = date('Y-m-d H:i:s', strtotime('-7 days'));
        $week2_start = date('Y-m-d H:i:s', strtotime('-14 days'));

        $sql1 = "SELECT COUNT(*) FROM $table WHERE $dateColumn BETWEEN ? AND ? $extraWhere";
        $stmt1 = $conn->prepare($sql1);
        $stmt1->execute([$week1_start, $now]);
        $count1 = (int)$stmt1->fetchColumn();

        $sql2 = "SELECT COUNT(*) FROM $table WHERE $dateColumn BETWEEN ? AND ? $extraWhere";
        $stmt2 = $conn->prepare($sql2);
        $stmt2->execute([$week2_start, $week1_start]);
        $count2 = (int)$stmt2->fetchColumn();

        return $count1 - $count2;
    }

    // Helper for revenue trend
    function getRevenueTrend($conn) {
        $now = date('Y-m-d');
        $week1_start = date('Y-m-d', strtotime('-7 days'));
        $week2_start = date('Y-m-d', strtotime('-14 days'));

        $stmt1 = $conn->prepare("SELECT COALESCE(SUM(fee_amount), 0) FROM clearances WHERE date_issued BETWEEN ? AND ?");
        $stmt1->execute([$week1_start, $now]);
        $rev1 = (float)$stmt1->fetchColumn();

        $stmt2 = $conn->prepare("SELECT COALESCE(SUM(fee_amount), 0) FROM clearances WHERE date_issued BETWEEN ? AND ?");
        $stmt2->execute([$week2_start, $week1_start]);
        $rev2 = (float)$stmt2->fetchColumn();

        return $rev1 - $rev2;
    }

    // Total Residents
    $stmt = $conn->query("SELECT COUNT(*) FROM residents");
    $totalResidents = (int)$stmt->fetchColumn();
    $resTrend = getTrend($conn, 'residents', 'created_at');

    // Active Blotters
    $activeWhere = "AND (case_status = 'Active' OR case_status = 'Under Investigation')";
    $stmt = $conn->query("SELECT COUNT(*) FROM blotter_records WHERE 1=1 $activeWhere");
    $activeBlotters = (int)$stmt->fetchColumn();
    $blotterTrend = getTrend($conn, 'blotter_records', 'incident_datetime', $activeWhere);

    // Clearance Revenue
    $stmt = $conn->query("SELECT COALESCE(SUM(fee_amount), 0) FROM clearances");
    $clearanceRevenue = (float)$stmt->fetchColumn();
    $revTrend = getRevenueTrend($conn);

    // Crime Statistics
    $crimeWhere = "AND complaint_type IN ('Physical Injury', 'Property Damage', 'Theft', 'Trespassing')";
    $stmt = $conn->query("SELECT COUNT(*) FROM blotter_records WHERE 1=1 $crimeWhere");
    $crimeStats = (int)$stmt->fetchColumn();
    $crimeTrend = getTrend($conn, 'blotter_records', 'incident_datetime', $crimeWhere);

    // Curfew Violations
    try {
        $stmt = $conn->query("SELECT COUNT(*) FROM curfew_records");
        $curfewViolations = (int)$stmt->fetchColumn();
    } catch (Exception $e) {
        $curfewViolations = -1; // Indicator of failure
    }
    $curfewTrend = getTrend($conn, 'curfew_records', 'apprehension_datetime');

    // Emergency Logs (Now specifically for current month)
    $currentMonth = date('m');
    $currentYear = date('Y');
    $stmt = $conn->prepare("SELECT COUNT(*) FROM emergency_records WHERE MONTH(incident_datetime) = ? AND YEAR(incident_datetime) = ?");
    $stmt->execute([$currentMonth, $currentYear]);
    $emergencyMonth = (int)$stmt->fetchColumn();
    $emergencyTrend = getTrend($conn, 'emergency_records', 'incident_datetime');

    // Population breakdown
    $stmt = $conn->query("SELECT sex, COUNT(*) as count FROM residents GROUP BY sex");
    $sexBreakdown = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    $stmt = $conn->query("SELECT 
        SUM(CASE WHEN GetResidentAge(date_of_birth) >= 60 THEN 1 ELSE 0 END) as seniors,
        SUM(CASE WHEN GetResidentAge(date_of_birth) < 18 THEN 1 ELSE 0 END) as minors
        FROM residents");
    $ageBreakdown = $stmt->fetch(PDO::FETCH_ASSOC);

    sendResponse(true, [
        'total_residents' => $totalResidents,
        'res_trend' => $resTrend,
        'active_blotters' => $activeBlotters,
        'blotter_trend' => $blotterTrend,
        'clearance_revenue' => $clearanceRevenue,
        'rev_trend' => $revTrend,
        'crime_stats' => $crimeStats,
        'crime_trend' => $crimeTrend,
        'curfew_violations' => $curfewViolations,
        'curfew_trend' => $curfewTrend,
        'emergency_month' => $emergencyMonth,
        'emergency_trend' => $emergencyTrend,
        'sex' => [
            'male' => (int)($sexBreakdown['Male'] ?? 0),
            'female' => (int)($sexBreakdown['Female'] ?? 0)
        ],
        'age' => [
            'seniors' => (int)($ageBreakdown['seniors'] ?? 0),
            'minors' => (int)($ageBreakdown['minors'] ?? 0)
        ]
    ], 'Stats fetched successfully');

} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
