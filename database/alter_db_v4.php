<?php
require_once __DIR__ . '/../config/DatabaseConnection.php';

try {
    $db = DatabaseConnection::getInstance();
    $conn = $db->conn;

    echo "Starting database modernization to relational curfew violations tracking...\n";
    
    // Disable Foreign Key checks to safely drop and recreate tables
    $conn->exec("SET FOREIGN_KEY_CHECKS = 0;");
    echo "Foreign key checks temporarily disabled.\n";

    // Drop triggers on old curfew_records table
    $conn->exec("DROP TRIGGER IF EXISTS `trg_curfew_after_insert`;");
    $conn->exec("DROP TRIGGER IF EXISTS `trg_curfew_before_delete`;");
    echo "Stale curfew triggers dropped.\n";

    // Drop old curfew tables/views
    $conn->exec("DROP TABLE IF EXISTS `curfew_violators`;");
    $conn->exec("DROP TABLE IF EXISTS `curfew_violations`;");
    $conn->exec("DROP TABLE IF EXISTS `curfew_records`;");
    echo "Stale curfew tables dropped successfully.\n";

    // 1. Create curfew_violations table
    $q_violations = "
        CREATE TABLE IF NOT EXISTS `curfew_violations` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `violation_code` VARCHAR(20) NOT NULL COMMENT 'Display code: CRF-2025-001',
            `violation_date` DATETIME NOT NULL,
            `location` VARCHAR(255) NOT NULL,
            `violation_type` VARCHAR(100) NOT NULL DEFAULT 'Curfew breach' COMMENT 'Curfew breach, Loitering, etc.',
            `description` TEXT NOT NULL,
            `status` ENUM('Pending', 'Warning Issued', 'Resolved', 'Escalated') NOT NULL DEFAULT 'Pending',
            `logged_by` INT UNSIGNED NULL DEFAULT NULL COMMENT 'FK to users',
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_violation_code` (`violation_code`),
            KEY `idx_crfv_date` (`violation_date`),
            KEY `idx_crfv_status` (`status`),
            FOREIGN KEY (`logged_by`) REFERENCES `users`(`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $conn->exec($q_violations);
    echo "Table 'curfew_violations' created successfully.\n";

    // 2. Create curfew_violators table
    $q_violators = "
        CREATE TABLE IF NOT EXISTS `curfew_violators` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `violation_id` INT UNSIGNED NOT NULL,
            `person_type` ENUM('resident', 'non_resident') NOT NULL DEFAULT 'resident',
            `resident_id` INT UNSIGNED NULL DEFAULT NULL COMMENT 'FK to residents if registered',
            `full_name` VARCHAR(150) NOT NULL,
            `contact_number` VARCHAR(20) NULL DEFAULT NULL,
            `address` VARCHAR(255) NULL DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_crf_violator_type` (`person_type`),
            FOREIGN KEY (`violation_id`) REFERENCES `curfew_violations`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
            FOREIGN KEY (`resident_id`) REFERENCES `residents`(`resident_id`) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $conn->exec($q_violators);
    echo "Table 'curfew_violators' created successfully.\n";

    // 3. Seed default curfew violations
    echo "Seeding default curfew violations...\n";
    
    // Find active user for logging (fallback to 1)
    $activeUser = $conn->query("SELECT user_id FROM users LIMIT 1")->fetchColumn() ?: 1;

    $seeds = [
        [
            'code' => 'CRF-2025-001',
            'date' => '2025-04-14 22:45:00',
            'location' => 'Purok 1, Near Basketball Court',
            'type' => 'Curfew breach',
            'description' => 'Carlo Mendoza was apprehended loitering near the basketball court past 10PM curfew.',
            'status' => 'Warning Issued',
            'violators' => [
                ['type' => 'resident', 'search_first' => 'Carlo', 'search_last' => 'Mendoza', 'fallback_name' => 'Carlo Mendoza', 'contact' => '0917-111-2222', 'address' => 'Purok 1, Mabini St.']
            ]
        ],
        [
            'code' => 'CRF-2025-002',
            'date' => '2025-04-13 23:10:00',
            'location' => 'Purok 2, Street Corner',
            'type' => 'Curfew breach',
            'description' => 'Carla Navarro was apprehended at the street corner past 10PM. Released to parents with a formal warning.',
            'status' => 'Warning Issued',
            'violators' => [
                ['type' => 'resident', 'search_first' => 'Carla', 'search_last' => 'Navarro', 'fallback_name' => 'Carla Navarro', 'contact' => '0928-333-4444', 'address' => 'Purok 2, Rizal St.']
            ]
        ],
        [
            'code' => 'CRF-2025-003',
            'date' => '2025-04-12 23:55:00',
            'location' => 'Purok 4, Abandoned Lot',
            'type' => 'Loitering',
            'description' => 'Apprehended an unknown minor playing in the abandoned lot past midnight.',
            'status' => 'Resolved',
            'violators' => [
                ['type' => 'non_resident', 'fallback_name' => 'Unknown Minor (Male, ~16)', 'contact' => '', 'address' => 'Unknown Address']
            ]
        ],
        [
            'code' => 'CRF-2025-004',
            'date' => '2025-04-10 22:30:00',
            'location' => 'Purok 3, Video Game Shop',
            'type' => 'Curfew breach',
            'description' => 'Ricky Lim was found playing computer games after the curfew hours. Shop owner cautioned.',
            'status' => 'Pending',
            'violators' => [
                ['type' => 'non_resident', 'fallback_name' => 'Ricky Lim', 'contact' => '0945-888-9999', 'address' => 'Purok 3, Barangay Proper']
            ]
        ],
        [
            'code' => 'CRF-2025-005',
            'date' => '2025-04-07 01:15:00',
            'location' => 'Purok 5, Near Highway',
            'type' => 'Curfew breach',
            'description' => 'Jay Valdez was found walking along the high-risk highway corridor after midnight.',
            'status' => 'Escalated',
            'violators' => [
                ['type' => 'non_resident', 'fallback_name' => 'Jay Valdez', 'contact' => '0935-777-6666', 'address' => 'Purok 5, Highroad St.']
            ]
        ]
    ];

    $stmtViolation = $conn->prepare("
        INSERT INTO curfew_violations (violation_code, violation_date, location, violation_type, description, status, logged_by)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");

    $stmtViolator = $conn->prepare("
        INSERT INTO curfew_violators (violation_id, person_type, resident_id, full_name, contact_number, address)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    foreach ($seeds as $s) {
        $stmtViolation->execute([
            $s['code'],
            $s['date'],
            $s['location'],
            $s['type'],
            $s['description'],
            $s['status'],
            $activeUser
        ]);
        $violation_id = $conn->lastInsertId();

        foreach ($s['violators'] as $v) {
            $resident_id = null;
            $name = $v['fallback_name'];

            if ($v['type'] === 'resident') {
                // Search for resident by first name and last name
                $stmtRes = $conn->prepare("SELECT resident_id, CONCAT(first_name, ' ', last_name) as full_name FROM residents WHERE first_name = ? AND last_name = ? LIMIT 1");
                $stmtRes->execute([$v['search_first'], $v['search_last']]);
                if ($res = $stmtRes->fetch()) {
                    $resident_id = $res['resident_id'];
                    $name = $res['full_name'];
                }
            }

            $stmtViolator->execute([
                $violation_id,
                $v['type'],
                $resident_id,
                $name,
                $v['contact'],
                $v['address']
            ]);
        }
    }
    echo "Default curfew seeds added successfully.\n";

    // 4. Create Audit Log Triggers
    echo "Creating triggers for 'curfew_violations'...\n";

    // Trigger A: After INSERT
    $conn->exec("
        CREATE TRIGGER `trg_curfew_after_insert`
        AFTER INSERT ON `curfew_violations`
        FOR EACH ROW
        BEGIN
            INSERT INTO `audit_logs` (`table_name`, `record_id`, `action_type`, `changed_by`, `new_values`, `description`)
            VALUES (
                'curfew_violations',
                NEW.id,
                'INSERT',
                NEW.logged_by,
                JSON_OBJECT(
                    'violation_code', NEW.violation_code,
                    'violation_date', NEW.violation_date,
                    'location',       NEW.location,
                    'violation_type', NEW.violation_type,
                    'status',         NEW.status
                ),
                CONCAT('Curfew violation logged: ', NEW.violation_code, ' — ', NEW.violation_type, ' at ', NEW.location)
            );
        END;
    ");
    echo "Trigger 'trg_curfew_after_insert' created successfully.\n";

    // Trigger B: Before DELETE
    $conn->exec("
        CREATE TRIGGER `trg_curfew_before_delete`
        BEFORE DELETE ON `curfew_violations`
        FOR EACH ROW
        BEGIN
            INSERT INTO `audit_logs` (`table_name`, `record_id`, `action_type`, `old_values`, `description`)
            VALUES (
                'curfew_violations',
                OLD.id,
                'DELETE',
                JSON_OBJECT(
                    'violation_code', OLD.violation_code,
                    'violation_type', OLD.violation_type,
                    'location',       OLD.location,
                    'status',         OLD.status
                ),
                CONCAT('Curfew violation deleted: ', OLD.violation_code, ' — ', OLD.violation_type)
            );
        END;
    ");
    echo "Trigger 'trg_curfew_before_delete' created successfully.\n";

    // Re-enable Foreign Key checks
    $conn->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo "Foreign key checks restored.\n";

    echo "Database modernized for relational curfew violations successfully!\n";

} catch (Exception $e) {
    if (isset($conn)) {
        $conn->exec("SET FOREIGN_KEY_CHECKS = 1;");
    }
    echo "Error running database alteration: " . $e->getMessage() . "\n";
    exit(1);
}
?>
