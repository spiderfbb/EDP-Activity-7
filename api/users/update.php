<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');

require_once '../../config/DatabaseConnection.php';
require_once '../../utils/response.php';
require_once '../../utils/security.php';
require_once '../../utils/session.php';

requireLogin();

// Only Barangay Admin (role_id = 1) can manage system users
if (intval($_SESSION['role_id']) !== 1) {
    sendResponse(false, [], 'Unauthorized. Administrative privileges required.');
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    $input = $_POST;
}

$input = sanitizeInput($input);

if (empty($input['user_id'])) {
    sendResponse(false, [], "User ID is required.");
}

try {
    $db = DatabaseConnection::getInstance();
    $user_id = intval($input['user_id']);

    // Fetch existing user data
    $stmtUser = $db->conn->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmtUser->execute([$user_id]);
    $existing = $stmtUser->fetch();
    if (!$existing) {
        sendResponse(false, [], "User account not found.");
    }

    $oldValues = [
        'first_name' => $existing['first_name'],
        'last_name' => $existing['last_name'],
        'email' => $existing['email'],
        'role_id' => intval($existing['role_id']),
        'account_status' => $existing['account_status']
    ];

    $newValues = $oldValues;
    $params = [];
    $updateFields = [];

    // Optional updates
    if (isset($input['first_name'])) {
        $updateFields[] = "first_name = ?";
        $params[] = $input['first_name'];
        $newValues['first_name'] = $input['first_name'];
    }
    if (isset($input['last_name'])) {
        $updateFields[] = "last_name = ?";
        $params[] = $input['last_name'];
        $newValues['last_name'] = $input['last_name'];
    }
    if (isset($input['email'])) {
        $updateFields[] = "email = ?";
        $params[] = $input['email'];
        $newValues['email'] = $input['email'];
    }
    if (isset($input['role_id'])) {
        $role_id = intval($input['role_id']);
        // Verify role exists
        $stmtRole = $db->conn->prepare("SELECT COUNT(*) FROM roles WHERE role_id = ?");
        $stmtRole->execute([$role_id]);
        if ($stmtRole->fetchColumn() == 0) {
            sendResponse(false, [], "Selected role does not exist.");
        }
        $updateFields[] = "role_id = ?";
        $params[] = $role_id;
        $newValues['role_id'] = $role_id;
    }
    if (isset($input['account_status'])) {
        $updateFields[] = "account_status = ?";
        $params[] = $input['account_status'];
        $newValues['account_status'] = $input['account_status'];
    }
    if (!empty($input['password'])) {
        $updateFields[] = "password_hash = ?";
        $params[] = password_hash($input['password'], PASSWORD_BCRYPT);
        $newValues['password'] = "[PASSWORD RESET]"; // Mask in diff log
    }

    if (empty($updateFields)) {
        sendResponse(true, [], 'No changes were made.');
    }

    $params[] = $user_id;
    $sql = "UPDATE users SET " . implode(", ", $updateFields) . " WHERE user_id = ?";
    $stmtUpdate = $db->conn->prepare($sql);
    $result = $stmtUpdate->execute($params);

    if ($result) {
        // Calculate only the changed fields for audit log clarity
        $changesOld = [];
        $changesNew = [];
        foreach ($oldValues as $k => $v) {
            if ($newValues[$k] != $v) {
                $changesOld[$k] = $v;
                $changesNew[$k] = $newValues[$k];
            }
        }
        if (!empty($input['password'])) {
            $changesOld['password'] = "********";
            $changesNew['password'] = "[PASSWORD RESET]";
        }

        // Insert into audit logs
        $stmtLog = $db->conn->prepare("
            INSERT INTO audit_logs (table_name, record_id, action_type, changed_by, old_values, new_values, description, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $desc = "Updated system user account: {$existing['first_name']} {$existing['last_name']} (#{$user_id})";
        
        $stmtLog->execute([
            'users', 
            $user_id, 
            'UPDATE', 
            $_SESSION['user_id'], 
            json_encode($changesOld), 
            json_encode($changesNew), 
            $desc, 
            $ip
        ]);

        sendResponse(true, [], 'User account updated successfully.');
    } else {
        sendResponse(false, [], 'Failed to update user account.');
    }

} catch (PDOException $e) {
    sendResponse(false, [], 'Database error: ' . $e->getMessage());
}
?>
