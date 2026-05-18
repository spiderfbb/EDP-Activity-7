<?php
require_once '../config/DatabaseConnection.php';

try {
    $db = DatabaseConnection::getInstance();
    $conn = $db->conn;

    // Add new columns to residents table
    $alterQueries = [
        "ALTER TABLE `residents` ADD COLUMN `suffix` VARCHAR(20) NULL DEFAULT NULL AFTER `last_name`",
        "ALTER TABLE `residents` ADD COLUMN `partner_id` INT UNSIGNED NULL DEFAULT NULL AFTER `civil_status`",
        "ALTER TABLE `residents` ADD COLUMN `partner_name` VARCHAR(150) NULL DEFAULT NULL AFTER `partner_id`",
        "ALTER TABLE `residents` ADD COLUMN `occupation_status` ENUM('Employed', 'Self-Employed', 'Student', 'Unemployed', 'Other') NOT NULL DEFAULT 'Unemployed' AFTER `occupation`",
        "ALTER TABLE `residents` ADD COLUMN `employer_name` VARCHAR(150) NULL DEFAULT NULL AFTER `occupation_status`",
        "ALTER TABLE `residents` ADD COLUMN `school_name` VARCHAR(150) NULL DEFAULT NULL AFTER `employer_name`",
        "ALTER TABLE `residents` ADD COLUMN `school_address` VARCHAR(255) NULL DEFAULT NULL AFTER `school_name`"
    ];

    foreach ($alterQueries as $query) {
        try {
            $conn->exec($query);
            echo "Successfully executed: $query\n";
        } catch (PDOException $e) {
            echo "Error executing: $query\n";
            echo $e->getMessage() . "\n";
        }
    }
    
    // Also add Foreign Key constraint for partner_id
    try {
        $fkQuery = "ALTER TABLE `residents` ADD CONSTRAINT `fk_resident_partner` FOREIGN KEY (`partner_id`) REFERENCES `residents`(`resident_id`) ON DELETE SET NULL ON UPDATE CASCADE";
        $conn->exec($fkQuery);
        echo "Successfully added foreign key for partner_id\n";
    } catch (PDOException $e) {
        echo "Error adding foreign key: \n";
        echo $e->getMessage() . "\n";
    }

    echo "Database alteration complete.\n";

} catch (Exception $e) {
    echo "Connection error: " . $e->getMessage();
}
?>
