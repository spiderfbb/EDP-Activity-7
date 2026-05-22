<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/session.php';

requireLogin();

try {
    $db = DatabaseConnection::getInstance();
    
    $user_filter = isset($_GET['user_id']) && $_GET['user_id'] !== '' ? intval($_GET['user_id']) : null;
    $action_filter = isset($_GET['action_type']) && $_GET['action_type'] !== '' ? $_GET['action_type'] : null;
    $module_filter = isset($_GET['table_name']) && $_GET['table_name'] !== '' ? $_GET['table_name'] : null;
    $start_date = isset($_GET['start_date']) && $_GET['start_date'] !== '' ? $_GET['start_date'] : null;
    $end_date = isset($_GET['end_date']) && $_GET['end_date'] !== '' ? $_GET['end_date'] : null;

    $where = [];
    $params = [];

    if ($user_filter !== null) {
        $where[] = "a.changed_by = ?";
        $params[] = $user_filter;
    }
    if ($action_filter !== null) {
        $where[] = "a.action_type = ?";
        $params[] = $action_filter;
    }
    if ($module_filter !== null) {
        $where[] = "a.table_name = ?";
        $params[] = $module_filter;
    }
    if ($start_date !== null) {
        $where[] = "DATE(a.logged_at) >= ?";
        $params[] = $start_date;
    }
    if ($end_date !== null) {
        $where[] = "DATE(a.logged_at) <= ?";
        $params[] = $end_date;
    }

    $whereClause = "";
    if (!empty($where)) {
        $whereClause = "WHERE " . implode(" AND ", $where);
    }

    $sql = "
        SELECT a.log_id, a.table_name, a.record_id, a.action_type, 
               a.description, a.ip_address, a.logged_at, a.old_values, a.new_values,
               CONCAT(u.first_name, ' ', u.last_name) AS changed_by_name 
        FROM audit_logs a
        LEFT JOIN users u ON a.changed_by = u.user_id
        $whereClause
        ORDER BY a.log_id DESC
        LIMIT 200
    ";

    $stmt = $db->conn->prepare($sql);
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
    
    sendResponse(true, ['logs' => $logs]);
    
} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
