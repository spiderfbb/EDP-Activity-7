<?php
require_once __DIR__ . '/../config/DatabaseConnection.php';

try {
    $db = DatabaseConnection::getInstance();
    $conn = $db->conn;

    echo "Starting database modernization for clean System Roles structure...\n";
    
    $conn->exec("SET FOREIGN_KEY_CHECKS = 0;");
    echo "Foreign key checks disabled.\n";
    
    // Drop existing roles table contents
    $conn->exec("TRUNCATE TABLE `roles`;");
    echo "Stale roles table truncated.\n";
    
    // Seed exactly the two system roles
    $stmt = $conn->prepare("INSERT INTO `roles` (`role_id`, `role_name`, `role_description`, `permissions`) VALUES (?, ?, ?, ?)");
    
    $adminPerms = json_encode(['residents_write', 'blotter_write', 'clearance_issue', 'system_settings', 'audit_logs']);
    $secPerms = json_encode(['residents_write', 'blotter_write', 'clearance_issue']);
    
    $stmt->execute([1, 'Barangay Admin', 'Full administrative access, manages system configuration, roles, permissions, and users.', $adminPerms]);
    $stmt->execute([2, 'Barangay Secretary', 'Standard operational access, manages residents, officials, document issuance, peace & order logs.', $secPerms]);
    
    echo "Seeded clean System Roles (Barangay Admin and Barangay Secretary).\n";
    
    // Map existing users to the new roles
    // Anyone with old role 4 (Admin) or 1 (Captain) gets role 1 (Admin)
    // Anyone with old role 3 (Tanod) or 2 (Secretary) gets role 2 (Secretary)
    $conn->exec("UPDATE `users` SET `role_id` = 1 WHERE `role_id` IN (1, 4)");
    $conn->exec("UPDATE `users` SET `role_id` = 2 WHERE `role_id` IN (2, 3)");
    
    echo "Mapped all system users to the unified role structure.\n";
    
    $conn->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo "Foreign key checks restored.\n";
    
    echo "Database modernization completed successfully!\n";

} catch (PDOException $e) {
    if (isset($conn)) {
        $conn->exec("SET FOREIGN_KEY_CHECKS = 1;");
    }
    echo "Database migration error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
