<?php
require_once __DIR__ . '/../config/DatabaseConnection.php';

try {
    $db = DatabaseConnection::getInstance();
    $conn = $db->conn;

    echo "Modifying audit_logs action_type ENUM to support VIEW logs...\n";
    
    $conn->exec("ALTER TABLE `audit_logs` MODIFY COLUMN `action_type` ENUM('INSERT','UPDATE','DELETE','VIEW') NOT NULL;");
    
    echo "Successfully updated audit_logs schema!\n";

} catch (PDOException $e) {
    echo "Database migration error: " . $e->getMessage() . "\n";
    exit(1);
}
?>
