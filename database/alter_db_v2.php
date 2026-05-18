<?php
require_once '../config/DatabaseConnection.php';

try {
    $db = DatabaseConnection::getInstance();
    $conn = $db->conn;

    $queries = [
        // Residents
        "ALTER TABLE `residents` ADD COLUMN `parent_id` INT UNSIGNED NULL DEFAULT NULL AFTER `suffix`",
        "ALTER TABLE `residents` ADD COLUMN `parent_name` VARCHAR(150) NULL DEFAULT NULL AFTER `parent_id`",
        "ALTER TABLE `residents` ADD COLUMN `profile_photo` VARCHAR(255) NULL DEFAULT NULL AFTER `resident_status`",
        "ALTER TABLE `residents` ADD CONSTRAINT `fk_resident_parent` FOREIGN KEY (`parent_id`) REFERENCES `residents`(`resident_id`) ON DELETE SET NULL ON UPDATE CASCADE",

        // Blotter Records
        "ALTER TABLE `blotter_records` ADD COLUMN `case_number` VARCHAR(30) NULL DEFAULT NULL AFTER `blotter_code`",
        "ALTER TABLE `blotter_records` ADD COLUMN `complainant_is_resident` TINYINT(1) NOT NULL DEFAULT 1 AFTER `complainant_res_id`",
        "ALTER TABLE `blotter_records` MODIFY COLUMN `case_status` ENUM('Settled', 'Under Investigation', 'Dismissed', 'Escalated') NOT NULL DEFAULT 'Under Investigation'",
        
        // Blotter Respondents (New Table)
        "CREATE TABLE IF NOT EXISTS `blotter_respondents` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `blotter_id` INT UNSIGNED NOT NULL,
            `resident_id` INT UNSIGNED NULL DEFAULT NULL,
            `respondent_name` VARCHAR(150) NULL DEFAULT NULL,
            PRIMARY KEY (`id`),
            FOREIGN KEY (`blotter_id`) REFERENCES `blotter_records`(`blotter_id`) ON DELETE CASCADE,
            FOREIGN KEY (`resident_id`) REFERENCES `residents`(`resident_id`) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        // Clearances
        "ALTER TABLE `clearances` ADD COLUMN `requestor_is_resident` TINYINT(1) NOT NULL DEFAULT 1 AFTER `resident_id`",

        // Curfew Records
        "ALTER TABLE `curfew_records` ADD COLUMN `detained_at` DATETIME NULL DEFAULT NULL AFTER `apprehension_datetime`",
        "ALTER TABLE `curfew_records` ADD COLUMN `released_at` DATETIME NULL DEFAULT NULL AFTER `detained_at`"
    ];

    foreach ($queries as $query) {
        try {
            $conn->exec($query);
            echo "Successfully executed: " . substr($query, 0, 50) . "...\n";
        } catch (PDOException $e) {
            echo "Error executing query: " . $e->getMessage() . "\n";
        }
    }

    echo "Database alteration v2 complete.\n";

} catch (Exception $e) {
    echo "Connection error: " . $e->getMessage();
}
?>
