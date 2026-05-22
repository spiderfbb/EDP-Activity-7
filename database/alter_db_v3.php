<?php
require_once __DIR__ . '/../config/DatabaseConnection.php';

try {
    $db = DatabaseConnection::getInstance();
    $conn = $db->conn;

    echo "Starting database modernization to relational incident reporting system...\n";
    
    // Disable Foreign Key checks to safely drop and recreate dependent views and tables
    $conn->exec("SET FOREIGN_KEY_CHECKS = 0;");
    echo "Foreign key checks temporarily disabled.\n";

    // Drop old views and tables first
    $conn->exec("DROP VIEW IF EXISTS `vw_blotter_case_summary`;");
    $conn->exec("DROP VIEW IF EXISTS `blotter_records`;");
    $conn->exec("DROP TABLE IF EXISTS `incident_participants`;");
    $conn->exec("DROP TABLE IF EXISTS `incident_reports`;");
    $conn->exec("DROP TABLE IF EXISTS `barangay_officials`;");
    $conn->exec("DROP TABLE IF EXISTS `blotter_respondents`;");
    $conn->exec("DROP TABLE IF EXISTS `blotter_records`;");
    echo "Stale blotter views and tables dropped successfully.\n";

    // 1. Create barangay_officials table
    $q_officials = "
        CREATE TABLE IF NOT EXISTS `barangay_officials` (
            `official_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `resident_id` INT UNSIGNED NULL DEFAULT NULL,
            `full_name` VARCHAR(150) NOT NULL,
            `position` VARCHAR(100) NOT NULL,
            `contact_number` VARCHAR(20) NULL DEFAULT NULL,
            `status` ENUM('Active', 'Inactive') NOT NULL DEFAULT 'Active',
            PRIMARY KEY (`official_id`),
            FOREIGN KEY (`resident_id`) REFERENCES `residents`(`resident_id`) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $conn->exec($q_officials);
    echo "Table 'barangay_officials' created successfully.\n";

    // Seed default barangay officials if table is empty
    $count = $conn->query("SELECT COUNT(*) FROM barangay_officials")->fetchColumn();
    if ($count == 0) {
        $stmt = $conn->prepare("
            INSERT INTO barangay_officials (resident_id, full_name, position, contact_number, status)
            VALUES (?, ?, ?, ?, 'Active')
        ");
        
        // Let's check existing residents to link them
        $res1 = $conn->query("SELECT resident_id FROM residents WHERE first_name='Juan' AND last_name='Dela Cruz'")->fetchColumn();
        $res2 = $conn->query("SELECT resident_id FROM residents WHERE first_name='Maria' AND last_name='Santos'")->fetchColumn();
        $res3 = $conn->query("SELECT resident_id FROM residents WHERE first_name='Roberto' AND last_name='Reyes'")->fetchColumn();

        $stmt->execute([$res1 ?: null, 'Juan Dela Cruz', 'Barangay Captain', '09171234567']);
        $stmt->execute([$res2 ?: null, 'Maria Santos', 'Barangay Kagawad', '09281234567']);
        $stmt->execute([$res3 ?: null, 'Roberto Reyes', 'Barangay Kagawad', '09391234567']);
        $stmt->execute([null, 'Jane Doe', 'Barangay Secretary', '09451234567']);
        
        echo "Default active barangay officials successfully seeded.\n";
    }

    // 2. Create incident_reports table
    $q_reports = "
        CREATE TABLE IF NOT EXISTS `incident_reports` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `case_id` VARCHAR(30) NOT NULL,
            `incident_type` VARCHAR(100) NOT NULL,
            `description` TEXT NOT NULL,
            `location` VARCHAR(255) NOT NULL,
            `date_reported` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `incident_date` DATETIME NOT NULL,
            `status` ENUM('Pending', 'In Progress', 'Resolved', 'Closed') NOT NULL DEFAULT 'Pending',
            `severity` ENUM('Low', 'Medium', 'High') NULL DEFAULT NULL,
            `assigned_officer` INT UNSIGNED NULL DEFAULT NULL,
            `created_by` INT UNSIGNED NOT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_case_id` (`case_id`),
            KEY `idx_incident_type` (`incident_type`),
            KEY `idx_incident_status` (`status`),
            KEY `idx_incident_date` (`incident_date`),
            FOREIGN KEY (`assigned_officer`) REFERENCES `barangay_officials`(`official_id`) ON DELETE SET NULL ON UPDATE CASCADE,
            FOREIGN KEY (`created_by`) REFERENCES `users`(`user_id`) ON DELETE RESTRICT ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $conn->exec($q_reports);
    echo "Table 'incident_reports' created successfully.\n";

    // 3. Create incident_participants table
    $q_participants = "
        CREATE TABLE IF NOT EXISTS `incident_participants` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `incident_id` INT UNSIGNED NOT NULL,
            `role` ENUM('complainant', 'respondent') NOT NULL,
            `person_type` ENUM('resident', 'non_resident', 'official', 'unknown') NOT NULL,
            `resident_id` INT UNSIGNED NULL DEFAULT NULL,
            `official_id` INT UNSIGNED NULL DEFAULT NULL,
            `full_name` VARCHAR(150) NULL DEFAULT NULL,
            `contact_number` VARCHAR(20) NULL DEFAULT NULL,
            `address` VARCHAR(255) NULL DEFAULT NULL,
            `notes` TEXT NULL DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_participant_role` (`role`),
            KEY `idx_participant_type` (`person_type`),
            FOREIGN KEY (`incident_id`) REFERENCES `incident_reports`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
            FOREIGN KEY (`resident_id`) REFERENCES `residents`(`resident_id`) ON DELETE SET NULL ON UPDATE CASCADE,
            FOREIGN KEY (`official_id`) REFERENCES `barangay_officials`(`official_id`) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ";
    $conn->exec($q_participants);
    echo "Table 'incident_participants' created successfully.\n";

    // Seed default incident reports if table is empty
    $countReports = $conn->query("SELECT COUNT(*) FROM incident_reports")->fetchColumn();
    if ($countReports == 0) {
        echo "Seeding default incident reports and participants...\n";
        
        $reports = [
            [
                'case_id' => 'BLT-2025-001',
                'incident_type' => 'Domestic Dispute',
                'description' => 'Verbal altercation between spouses escalating to physical threats.',
                'location' => 'Purok 1, Mabini Ave.',
                'incident_date' => '2025-04-10 14:30:00',
                'status' => 'In Progress',
                'severity' => 'Medium',
                'assigned_officer' => null,
                'created_by' => 1,
                'complainant' => ['person_type' => 'resident', 'first_name' => 'Maria', 'last_name' => 'Santos'],
                'respondent' => ['person_type' => 'non_resident', 'full_name' => 'Jose Santos', 'address' => 'Purok 1, Mabini Ave.']
            ],
            [
                'case_id' => 'BLT-2025-002',
                'incident_type' => 'Noise Complaint',
                'description' => 'Loud music disturbing neighbors past 10 PM.',
                'location' => 'Purok 5, Near Barangay Hall',
                'incident_date' => '2025-04-09 22:15:00',
                'status' => 'Resolved',
                'severity' => 'Low',
                'assigned_officer' => null,
                'created_by' => 1,
                'complainant' => ['person_type' => 'resident', 'first_name' => 'Ana', 'last_name' => 'Bautista'],
                'respondent' => ['person_type' => 'non_resident', 'full_name' => 'Unknown Party', 'address' => 'Unknown']
            ],
            [
                'case_id' => 'BLT-2025-003',
                'incident_type' => 'Physical Injury',
                'description' => 'Complainant sustained bruises after an altercation over boundary dispute.',
                'location' => 'Purok 2, Osmeña Circle',
                'incident_date' => '2025-04-08 18:00:00',
                'status' => 'Pending',
                'severity' => 'High',
                'assigned_officer' => null,
                'created_by' => 1,
                'complainant' => ['person_type' => 'resident', 'first_name' => 'Pedro', 'last_name' => 'Garcia'],
                'respondent' => ['person_type' => 'non_resident', 'full_name' => 'Ramon Cruz', 'address' => 'Purok 2']
            ],
            [
                'case_id' => 'BLT-2025-004',
                'incident_type' => 'Theft',
                'description' => 'Tools worth approx. PHP 5,000 stolen overnight.',
                'location' => 'Purok 3, Construction Site',
                'incident_date' => '2025-04-07 06:00:00',
                'status' => 'Pending',
                'severity' => 'Medium',
                'assigned_officer' => null,
                'created_by' => 1,
                'complainant' => ['person_type' => 'resident', 'first_name' => 'Roberto', 'last_name' => 'Reyes'],
                'respondent' => ['person_type' => 'non_resident', 'full_name' => 'Unknown', 'address' => 'Unknown']
            ],
            [
                'case_id' => 'BLT-2025-005',
                'incident_type' => 'Property Damage',
                'description' => 'Vandalism on property fence and gate.',
                'location' => 'Purok 4, Aguinaldo Lane',
                'incident_date' => '2025-04-05 20:00:00',
                'status' => 'Resolved',
                'severity' => 'Low',
                'assigned_officer' => null,
                'created_by' => 1,
                'complainant' => ['person_type' => 'resident', 'first_name' => 'Lourdes', 'last_name' => 'Fernandez'],
                'respondent' => ['person_type' => 'non_resident', 'full_name' => 'Barangay Youth', 'address' => 'Purok 4']
            ],
            [
                'case_id' => 'BLT-2025-006',
                'incident_type' => 'Trespassing',
                'description' => 'Unknown person repeatedly enters private property without permission.',
                'location' => 'Purok 5, Quezon Ave.',
                'incident_date' => '2025-04-03 13:45:00',
                'status' => 'Pending',
                'severity' => 'Medium',
                'assigned_officer' => null,
                'created_by' => 1,
                'complainant' => ['person_type' => 'resident', 'first_name' => 'Miguel', 'last_name' => 'Villanueva'],
                'respondent' => ['person_type' => 'non_resident', 'full_name' => 'Unnamed Individual', 'address' => 'Purok 5']
            ],
            [
                'case_id' => 'BLT-2025-007',
                'incident_type' => 'Domestic Dispute',
                'description' => 'Sibling dispute over inheritance matter resulting in threats.',
                'location' => 'Purok 3, Laurel St.',
                'incident_date' => '2025-04-01 09:30:00',
                'status' => 'In Progress',
                'severity' => 'Medium',
                'assigned_officer' => null,
                'created_by' => 2,
                'complainant' => ['person_type' => 'resident', 'first_name' => 'Elena', 'last_name' => 'Torres'],
                'respondent' => ['person_type' => 'non_resident', 'full_name' => 'Karl Torres', 'address' => 'Purok 3']
            ],
        ];

        $stmtReport = $conn->prepare("
            INSERT INTO incident_reports (
                case_id, incident_type, description, location, incident_date, 
                status, severity, assigned_officer, created_by
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        
        $stmtParticipant = $conn->prepare("
            INSERT INTO incident_participants (
                incident_id, role, person_type, resident_id, full_name, address
            ) VALUES (?, ?, ?, ?, ?, ?)
        ");

        foreach ($reports as $rep) {
            // Find active user
            $user_id = $rep['created_by'];
            $userExists = $conn->query("SELECT COUNT(*) FROM users WHERE user_id = $user_id")->fetchColumn();
            if (!$userExists) {
                $user_id = $conn->query("SELECT user_id FROM users LIMIT 1")->fetchColumn() ?: 1;
            }

            $stmtReport->execute([
                $rep['case_id'],
                $rep['incident_type'],
                $rep['description'],
                $rep['location'],
                $rep['incident_date'],
                $rep['status'],
                $rep['severity'],
                $rep['assigned_officer'],
                $user_id
            ]);
            $incident_id = $conn->lastInsertId();

            // Complainant
            $comp = $rep['complainant'];
            $resId = null;
            if ($comp['person_type'] === 'resident') {
                $resId = $conn->query("SELECT resident_id FROM residents WHERE first_name='{$comp['first_name']}' AND last_name='{$comp['last_name']}'")->fetchColumn();
            }
            $stmtParticipant->execute([
                $incident_id,
                'complainant',
                $comp['person_type'],
                $resId ?: null,
                $resId ? null : ($comp['first_name'] . ' ' . $comp['last_name']),
                null
            ]);

            // Respondent
            $resp = $rep['respondent'];
            $resIdResp = null;
            if ($resp['person_type'] === 'resident') {
                $resIdResp = $conn->query("SELECT resident_id FROM residents WHERE first_name='{$resp['first_name']}' AND last_name='{$resp['last_name']}'")->fetchColumn();
            }
            $stmtParticipant->execute([
                $incident_id,
                'respondent',
                $resp['person_type'],
                $resIdResp ?: null,
                $resIdResp ? null : $resp['full_name'],
                $resp['address'] ?? null
            ]);
        }
        echo "Default incident reports successfully seeded.\n";
    }

    // 4. Create blotter_records Backward Compatibility View
    $q_compat_view = "
        CREATE OR REPLACE VIEW `blotter_records` AS
        SELECT 
            ir.id AS blotter_id,
            ir.case_id AS blotter_code,
            ir.incident_type AS complaint_type,
            COALESCE(
                (SELECT GROUP_CONCAT(
                    CASE 
                        WHEN ip.person_type = 'resident' THEN TRIM(REGEXP_REPLACE(CONCAT(r.first_name, ' ', COALESCE(r.middle_name, ''), ' ', r.last_name, ' ', COALESCE(r.suffix, '')), ' +', ' '))
                        ELSE ip.full_name 
                    END SEPARATOR ', '
                ) FROM incident_participants ip 
                LEFT JOIN residents r ON ip.resident_id = r.resident_id
                WHERE ip.incident_id = ir.id AND ip.role = 'complainant'),
                'Unknown'
            ) AS complainant_name,
            (SELECT ip.resident_id FROM incident_participants ip 
             WHERE ip.incident_id = ir.id AND ip.role = 'complainant' AND ip.person_type = 'resident' 
             LIMIT 1) AS complainant_res_id,
            COALESCE(
                (SELECT GROUP_CONCAT(
                    CASE 
                        WHEN ip.person_type = 'resident' THEN TRIM(REGEXP_REPLACE(CONCAT(r.first_name, ' ', COALESCE(r.middle_name, ''), ' ', r.last_name, ' ', COALESCE(r.suffix, '')), ' +', ' '))
                        WHEN ip.person_type = 'official' THEN TRIM(REGEXP_REPLACE(CONCAT(o.full_name), ' +', ' '))
                        WHEN ip.person_type = 'unknown' THEN 'Unknown Person'
                        ELSE ip.full_name 
                    END SEPARATOR ', '
                ) FROM incident_participants ip 
                LEFT JOIN residents r ON ip.resident_id = r.resident_id
                LEFT JOIN barangay_officials o ON ip.official_id = o.official_id
                WHERE ip.incident_id = ir.id AND ip.role = 'respondent'),
                'Unknown'
            ) AS respondent_name,
            (SELECT ip.resident_id FROM incident_participants ip 
             WHERE ip.incident_id = ir.id AND ip.role = 'respondent' AND ip.person_type = 'resident' 
             LIMIT 1) AS respondent_res_id,
            ir.incident_date AS incident_datetime,
            ir.location AS incident_location,
            ir.description AS narrative,
            CASE 
                WHEN ir.status = 'Pending' THEN 'Under Investigation'
                WHEN ir.status = 'In Progress' THEN 'Under Investigation'
                WHEN ir.status = 'Resolved' THEN 'Settled'
                WHEN ir.status = 'Closed' THEN 'Settled'
                ELSE 'Under Investigation'
            END AS case_status,
            ir.created_by AS filed_by,
            ir.created_at AS created_at,
            ir.updated_at AS updated_at
        FROM incident_reports ir;
    ";
    $conn->exec($q_compat_view);
    echo "Backward compatibility VIEW 'blotter_records' created successfully.\n";

    // 5. Create vw_blotter_case_summary View
    $q_summary_view = "
        CREATE OR REPLACE VIEW `vw_blotter_case_summary` AS
        SELECT
          b.blotter_id,
          b.blotter_code,
          b.complaint_type,
          b.complainant_name,
          cr.resident_code      AS complainant_resident_code,
          b.respondent_name,
          rr.resident_code      AS respondent_resident_code,
          b.incident_datetime,
          DATE(b.incident_datetime)  AS incident_date,
          MONTHNAME(b.incident_datetime) AS incident_month,
          YEAR(b.incident_datetime)      AS incident_year,
          b.incident_location,
          b.case_status,
          CASE b.case_status
            WHEN 'Active'              THEN 'Open'
            WHEN 'Under Investigation' THEN 'In Progress'
            WHEN 'Settled'             THEN 'Closed'
            WHEN 'Dismissed'           THEN 'Closed'
          END                          AS status_category,
          CONCAT(u.first_name, ' ', u.last_name) AS filed_by_name,
          b.created_at
        FROM `blotter_records` b
        LEFT JOIN `residents`  cr ON b.complainant_res_id = cr.resident_id
        LEFT JOIN `residents`  rr ON b.respondent_res_id  = rr.resident_id
        LEFT JOIN `users`       u ON b.filed_by            = u.user_id
        ORDER BY b.incident_datetime DESC;
    ";
    $conn->exec($q_summary_view);
    echo "VIEW 'vw_blotter_case_summary' successfully re-linked.\n";

    // Re-enable Foreign Key checks
    $conn->exec("SET FOREIGN_KEY_CHECKS = 1;");
    echo "Foreign key checks restored.\n";

    echo "Database modernized successfully!\n";

} catch (Exception $e) {
    // Make sure we re-enable foreign keys if we crashed
    if (isset($conn)) {
        $conn->exec("SET FOREIGN_KEY_CHECKS = 1;");
    }
    echo "Error running database alteration: " . $e->getMessage() . "\n";
    exit(1);
}
?>
