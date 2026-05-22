<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/security.php';
require_once '../../utils/session.php';

requireLogin();

// Only Captain (1) and Admin (4) can change role permissions
if (!in_array($_SESSION['role_id'], [1, 4])) {
    sendResponse(false, [], 'Unauthorized. Administrative privileges required.');
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

// Do not strip arrays since permissions is an array
$role_id = isset($input['role_id']) ? intval($input['role_id']) : null;
$permissions = isset($input['permissions']) && is_array($input['permissions']) ? $input['permissions'] : [];

if (empty($role_id)) {
    sendResponse(false, [], "Role ID is required");
}

// Clean the permission strings to prevent any safety issues
$cleaned_permissions = [];
foreach ($permissions as $perm) {
    if (is_string($perm)) {
        $cleaned_permissions[] = preg_replace('/[^a-zA-Z0-9_]/', '', $perm);
    }
}

try {
    $db = DatabaseConnection::getInstance();
    
    // Verify role exists
    $stmtRole = $db->conn->prepare("SELECT * FROM roles WHERE role_id = ?");
    $stmtRole->execute([$role_id]);
    $role = $stmtRole->fetch();
    if (!$role) {
        sendResponse(false, [], "Role not found.");
    }

    $json_permissions = json_encode($cleaned_permissions);

    // Update role permissions
    $stmtUpdate = $db->conn->prepare("
        UPDATE roles 
        SET permissions = ?
        WHERE role_id = ?
    ");
    $result = $stmtUpdate->execute([$json_permissions, $role_id]);
    
    if ($result) {
        // Log this action
        $stmtLog = $db->conn->prepare("
            INSERT INTO audit_logs (table_name, record_id, action_type, changed_by, new_values, description, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $desc = "Updated permissions for role: {$role['role_name']}";
        $stmtLog->execute(['roles', $role_id, 'UPDATE', $_SESSION['user_id'], $json_permissions, $desc, $ip]);

        sendResponse(true, [], 'Role permissions updated successfully.');
    } else {
        sendResponse(false, [], 'Failed to update role permissions.');
    }

} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
