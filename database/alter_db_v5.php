<?php
require_once __DIR__ . '/../config/DatabaseConnection.php';

try {
    $db = DatabaseConnection::getInstance();
    $conn = $db->conn;

    echo "Starting database modernization for dynamic Role-Based Access Control (RBAC)...\n";
    
    // Check if the 'permissions' column exists in 'roles'
    $stmt = $conn->query("SHOW COLUMNS FROM `roles` LIKE 'permissions'");
    $columnExists = $stmt->fetch();

    if (!$columnExists) {
        $conn->exec("ALTER TABLE `roles` ADD COLUMN `permissions` TEXT NULL DEFAULT NULL;");
        echo "Column 'permissions' added to 'roles' table successfully.\n";
    } else {
        echo "Column 'permissions' already exists in 'roles' table.\n";
    }

    // Set standard permissions for each role in dynamic JSON format
    $rolesPermissions = [
        1 => ['residents_write', 'blotter_write', 'clearance_issue', 'system_settings', 'audit_logs'], // Barangay Captain
        2 => ['residents_write', 'blotter_write', 'clearance_issue'],                                 // Barangay Secretary
        3 => ['blotter_write'],                                                                       // Barangay Tanod
        4 => ['residents_write', 'blotter_write', 'clearance_issue', 'system_settings', 'audit_logs']  // Barangay Admin
    ];

    $updateStmt = $conn->prepare("UPDATE `roles` SET `permissions` = ? WHERE `role_id` = ?");
    foreach ($rolesPermissions as $roleId => $perms) {
        $jsonPerms = json_encode($perms);
        $updateStmt->execute([$jsonPerms, $roleId]);
        echo "Permissions seeded successfully for role ID {$roleId}.\n";
    }

    echo "Database modernization completed successfully!\n";

} catch (PDOException $e) {
    echo "Database migration error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
