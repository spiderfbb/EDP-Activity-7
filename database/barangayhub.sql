-- ═══════════════════════════════════════════════════════════════════════════════
--  BISMS — Barangay Information and Services Management System
--  Complete MySQL Database Schema
--  Generated from: index.html, styles.css, script.js (BarangayHub Frontend)
--  Compatible with: phpMyAdmin 5.x / MySQL Workbench 8.x / MySQL 8.0+
-- ═══════════════════════════════════════════════════════════════════════════════
--
--  EXECUTION ORDER (important — run in full, do not skip sections)
--  1. CREATE DATABASE
--  2. CREATE TABLES (no FK dependency order respected)
--  3. ALTER TABLE (adds FK constraints after all tables exist)
--  4. INSERT sample data
--  5. TRIGGERS
--  6. VIEWS
--  7. STORED PROCEDURE
--  8. STORED FUNCTION
-- ═══════════════════════════════════════════════════════════════════════════════

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+08:00"; -- Philippine Standard Time (PST)
SET NAMES utf8mb4;
SET CHARACTER SET utf8mb4;

-- ─────────────────────────────────────────────────────────────
-- SECTION 1 — DATABASE
-- ─────────────────────────────────────────────────────────────

CREATE DATABASE IF NOT EXISTS `bisms_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `bisms_db`;

-- ─────────────────────────────────────────────────────────────
-- SECTION 2 — TABLE DEFINITIONS
-- ─────────────────────────────────────────────────────────────

-- ┌─────────────────────────────────────────────────────────┐
-- │ TABLE: roles                                            │
-- │ Purpose: Defines system access levels for user accounts │
-- │ Source:  script.js → user.role (Barangay Admin, etc.)  │
-- └─────────────────────────────────────────────────────────┘
CREATE TABLE IF NOT EXISTS `roles` (
  `role_id`          TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_name`        VARCHAR(60)      NOT NULL,
  `role_description` VARCHAR(255)     NOT NULL DEFAULT '',
  `created_at`       TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `uq_role_name` (`role_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='System roles and access levels for BISMS users';


-- ┌─────────────────────────────────────────────────────────┐
-- │ TABLE: security_questions                               │
-- │ Purpose: Master list of security questions for recovery │
-- │ Source:  script.js → recoveryStep1() qMap, reg-secq    │
-- └─────────────────────────────────────────────────────────┘
CREATE TABLE IF NOT EXISTS `security_questions` (
  `question_id`   TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question_key`  VARCHAR(30)      NOT NULL COMMENT 'Short key used in JS: pet, school, mother, city',
  `question_text` VARCHAR(255)     NOT NULL,
  `is_active`     TINYINT(1)       NOT NULL DEFAULT 1,
  PRIMARY KEY (`question_id`),
  UNIQUE KEY `uq_question_key` (`question_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Predefined security questions for password recovery';


-- ┌─────────────────────────────────────────────────────────────────────┐
-- │ TABLE: users                                                        │
-- │ Purpose: System user accounts — authentication and user management  │
-- │ Source:  script.js → mockUsers[], doLogin(), doRegister()          │
-- │ Fields:  email, password, secq, secanswer, fname, lname, role      │
-- └─────────────────────────────────────────────────────────────────────┘
CREATE TABLE IF NOT EXISTS `users` (
  `user_id`          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `role_id`          TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `first_name`       VARCHAR(80)     NOT NULL,
  `last_name`        VARCHAR(80)     NOT NULL,
  `email`            VARCHAR(150)    NOT NULL,
  `password_hash`    VARCHAR(255)    NOT NULL COMMENT 'Bcrypt hash via password_hash()',
  `question_id`      TINYINT UNSIGNED NOT NULL COMMENT 'FK to security_questions',
  `security_answer`  VARCHAR(255)    NOT NULL COMMENT 'Hashed or lowercased answer for verification',
  `account_status`   ENUM('Active','Inactive','Suspended')
                                     NOT NULL DEFAULT 'Active',
  `last_login`       DATETIME            NULL DEFAULT NULL,
  `profile_photo`    VARCHAR(255)        NULL DEFAULT NULL COMMENT 'Relative path to uploaded photo',
  `created_at`       TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_user_email` (`email`),
  KEY `idx_user_role` (`role_id`),
  KEY `idx_user_status` (`account_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='System users — login, registration, and user management';


-- ┌──────────────────────────────────────────────────────────────────────┐
-- │ TABLE: password_recovery_tokens                                      │
-- │ Purpose: Tracks temporary password reset sessions                    │
-- │ Source:  script.js → recoveryEmail, recoveryStep1/2/3()            │
-- └──────────────────────────────────────────────────────────────────────┘
CREATE TABLE IF NOT EXISTS `password_recovery_tokens` (
  `token_id`     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`      INT UNSIGNED NOT NULL,
  `token_hash`   VARCHAR(255) NOT NULL COMMENT 'SHA-256 hash of the reset token',
  `step_reached` TINYINT      NOT NULL DEFAULT 1 COMMENT '1=email verified, 2=question answered, 3=reset done',
  `is_used`      TINYINT(1)   NOT NULL DEFAULT 0,
  `expires_at`   DATETIME     NOT NULL COMMENT 'Token valid for 30 minutes',
  `created_at`   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`token_id`),
  KEY `idx_prt_user` (`user_id`),
  KEY `idx_prt_token` (`token_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Temporary tokens for 3-step password recovery flow';


-- ┌───────────────────────────────────────────────────────────────────┐
-- │ TABLE: households                                                 │
-- │ Purpose: Household/family unit reference (parent of residents)   │
-- │ Source:  script.js → residents[].hhid (HH-012, HH-005, etc.)    │
-- └───────────────────────────────────────────────────────────────────┘
CREATE TABLE IF NOT EXISTS `households` (
  `household_id`     INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `household_code`   VARCHAR(20)     NOT NULL COMMENT 'Display code: HH-012, HH-005, etc.',
  `purok`            ENUM('Purok 1','Purok 2','Purok 3','Purok 4','Purok 5','Purok 6','Purok 7')
                                     NOT NULL,
  `street_address`   VARCHAR(255)    NOT NULL,
  `household_head`   VARCHAR(150)        NULL DEFAULT NULL COMMENT 'Full name of household head',
  `member_count`     TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `notes`            TEXT                NULL,
  `created_at`       TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`household_id`),
  UNIQUE KEY `uq_household_code` (`household_code`),
  KEY `idx_household_purok` (`purok`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Household/family units — parent of resident records';


-- ┌───────────────────────────────────────────────────────────────────────────┐
-- │ TABLE: residents                                                          │
-- │ Purpose: Core resident registry for the barangay                         │
-- │ Source:  script.js → residents[] array, saveResident(), renderResidents()│
-- │ Fields:  id, name, dob, age(computed), sex, purok, address, civil,       │
-- │          occupation, contact, hhid, status                               │
-- └───────────────────────────────────────────────────────────────────────────┘
CREATE TABLE IF NOT EXISTS `residents` (
  `resident_id`    INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `resident_code`  VARCHAR(20)     NOT NULL COMMENT 'Display code: RES-001, RES-002, etc.',
  `household_id`   INT UNSIGNED        NULL DEFAULT NULL COMMENT 'FK to households',
  `first_name`     VARCHAR(80)     NOT NULL,
  `middle_name`    VARCHAR(80)         NULL DEFAULT NULL,
  `last_name`      VARCHAR(80)     NOT NULL,
  `date_of_birth`  DATE            NOT NULL,
  `sex`            ENUM('Male','Female')
                                   NOT NULL,
  `civil_status`   ENUM('Single','Married','Widowed','Separated','Annulled')
                                   NOT NULL DEFAULT 'Single',
  `purok`          ENUM('Purok 1','Purok 2','Purok 3','Purok 4','Purok 5','Purok 6','Purok 7')
                                   NOT NULL,
  `street_address` VARCHAR(255)    NOT NULL,
  `occupation`     VARCHAR(100)        NULL DEFAULT NULL,
  `contact_number` VARCHAR(15)         NULL DEFAULT NULL,
  `resident_status` ENUM('Active','Inactive','Deceased')
                                   NOT NULL DEFAULT 'Active',
  `created_by`     INT UNSIGNED        NULL DEFAULT NULL COMMENT 'FK to users — who added this record',
  `created_at`     TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`     TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`resident_id`),
  UNIQUE KEY `uq_resident_code` (`resident_code`),
  KEY `idx_resident_household` (`household_id`),
  KEY `idx_resident_purok` (`purok`),
  KEY `idx_resident_status` (`resident_status`),
  KEY `idx_resident_name` (`last_name`, `first_name`),
  KEY `idx_resident_dob` (`date_of_birth`),
  KEY `idx_resident_created_by` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Core barangay resident registry — all resident profiles';


-- ┌──────────────────────────────────────────────────────────────────────────┐
-- │ TABLE: blotter_records                                                   │
-- │ Purpose: Barangay blotter and incident case records                      │
-- │ Source:  script.js → blotterRecords[], saveBlotter(), updateBlotterStatus│
-- │ Fields:  id, type, complainant, respondent, datetime, location,          │
-- │          narrative, status                                               │
-- └──────────────────────────────────────────────────────────────────────────┘
CREATE TABLE IF NOT EXISTS `blotter_records` (
  `blotter_id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `blotter_code`       VARCHAR(20)  NOT NULL COMMENT 'Display code: BLT-2025-001',
  `complaint_type`     ENUM(
                         'Domestic Dispute',
                         'Physical Injury',
                         'Property Damage',
                         'Noise Complaint',
                         'Theft',
                         'Trespassing',
                         'Other'
                       )            NOT NULL,
  `complainant_name`   VARCHAR(150) NOT NULL COMMENT 'May be a resident or external party',
  `complainant_res_id` INT UNSIGNED     NULL DEFAULT NULL COMMENT 'FK to residents if complainant is a resident',
  `respondent_name`    VARCHAR(150) NOT NULL COMMENT 'May be known or unknown party',
  `respondent_res_id`  INT UNSIGNED     NULL DEFAULT NULL COMMENT 'FK to residents if respondent is a resident',
  `incident_datetime`  DATETIME     NOT NULL,
  `incident_location`  VARCHAR(255) NOT NULL,
  `narrative`          TEXT             NULL COMMENT 'Full incident narrative/description',
  `case_status`        ENUM('Active','Under Investigation','Settled','Dismissed')
                                    NOT NULL DEFAULT 'Active',
  `filed_by`           INT UNSIGNED     NULL DEFAULT NULL COMMENT 'FK to users — who filed the record',
  `created_at`         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`blotter_id`),
  UNIQUE KEY `uq_blotter_code` (`blotter_code`),
  KEY `idx_blotter_type` (`complaint_type`),
  KEY `idx_blotter_status` (`case_status`),
  KEY `idx_blotter_datetime` (`incident_datetime`),
  KEY `idx_blotter_complainant_res` (`complainant_res_id`),
  KEY `idx_blotter_respondent_res` (`respondent_res_id`),
  KEY `idx_blotter_filed_by` (`filed_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Barangay blotter and incident case records';


-- ┌──────────────────────────────────────────────────────────────────────────┐
-- │ TABLE: clearances                                                        │
-- │ Purpose: Barangay clearances and certificate issuance tracking          │
-- │ Source:  script.js → clearanceRecords[], saveClearance(), printDummy()  │
-- │ Fields:  id, requestor, type, purpose, date, fee, status               │
-- └──────────────────────────────────────────────────────────────────────────┘
CREATE TABLE IF NOT EXISTS `clearances` (
  `clearance_id`      INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `control_number`    VARCHAR(25)      NOT NULL COMMENT 'Display code: CLR-2025-0089',
  `resident_id`       INT UNSIGNED         NULL DEFAULT NULL COMMENT 'FK to residents — the requestor',
  `requestor_name`    VARCHAR(150)     NOT NULL COMMENT 'Captured name at time of issuance',
  `document_type`     ENUM(
                        'Barangay Clearance',
                        'Certificate of Residency',
                        'Certificate of Indigency',
                        'Business Clearance',
                        'Good Moral Certificate'
                      )                NOT NULL,
  `purpose`           VARCHAR(255)     NOT NULL,
  `date_issued`       DATE             NOT NULL,
  `fee_amount`        DECIMAL(8,2)     NOT NULL DEFAULT 0.00,
  `clearance_status`  ENUM('Issued','Pending','Cancelled')
                                       NOT NULL DEFAULT 'Pending',

  `remarks`           VARCHAR(255)         NULL DEFAULT NULL,
  `created_at`        TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`        TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`clearance_id`),
  UNIQUE KEY `uq_control_number` (`control_number`),
  KEY `idx_clearance_resident` (`resident_id`),
  KEY `idx_clearance_type` (`document_type`),
  KEY `idx_clearance_status` (`clearance_status`),
  KEY `idx_clearance_date` (`date_issued`)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Barangay clearances and official certificate issuance records';


-- ┌──────────────────────────────────────────────────────────────────────────┐
-- │ TABLE: emergency_records                                                 │
-- │ Purpose: Emergency incident log (fire, flood, accident, medical, crime) │
-- │ Source:  script.js → emergencyRecords[], saveEmergency()               │
-- │ Fields:  id, type, datetime, location, desc, responders, action, status │
-- └──────────────────────────────────────────────────────────────────────────┘
CREATE TABLE IF NOT EXISTS `emergency_records` (
  `emergency_id`     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `incident_code`    VARCHAR(20)  NOT NULL COMMENT 'Display code: EMG-2025-001',
  `incident_type`    ENUM('Fire','Flood','Accident','Medical','Crime')
                                  NOT NULL,
  `incident_datetime` DATETIME    NOT NULL,
  `location`         VARCHAR(255) NOT NULL,
  `description`      TEXT             NULL,
  `responders`       VARCHAR(255)     NULL COMMENT 'e.g. BFP, BDRRMC, Barangay Tanod',
  `action_taken`     TEXT             NULL,
  `incident_status`  ENUM('Ongoing','Contained','Resolved')
                                  NOT NULL DEFAULT 'Ongoing',
  `logged_by`        INT UNSIGNED     NULL DEFAULT NULL COMMENT 'FK to users',
  `created_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`emergency_id`),
  UNIQUE KEY `uq_incident_code` (`incident_code`),
  KEY `idx_emg_type` (`incident_type`),
  KEY `idx_emg_status` (`incident_status`),
  KEY `idx_emg_datetime` (`incident_datetime`),
  KEY `idx_emg_logged_by` (`logged_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Emergency incident log — fire, flood, accident, medical, crime';


-- ┌──────────────────────────────────────────────────────────────────────────┐
-- │ TABLE: curfew_records                                                    │
-- │ Purpose: Nighttime curfew violation log for minors                      │
-- │ Source:  script.js → curfewRecords[], saveCurfew()                     │
-- │ Fields:  id, name, age, datetime, location, action, guardian           │
-- └──────────────────────────────────────────────────────────────────────────┘
CREATE TABLE IF NOT EXISTS `curfew_records` (
  `curfew_id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `record_code`          VARCHAR(20)  NOT NULL COMMENT 'Display code: CRF-2025-001',
  `violator_name`        VARCHAR(150) NOT NULL COMMENT 'Name of the minor apprehended',
  `resident_id`          INT UNSIGNED     NULL DEFAULT NULL COMMENT 'FK to residents if violator is registered',
  `violator_age`         TINYINT UNSIGNED NOT NULL,
  `apprehension_datetime` DATETIME    NOT NULL,
  `location`             VARCHAR(255) NOT NULL,
  `action_taken`         VARCHAR(255) NOT NULL,
  `guardian_notified`    ENUM('Yes','No','N/A')
                                      NOT NULL DEFAULT 'No',
  `guardian_name`        VARCHAR(150)     NULL DEFAULT NULL,
  `logged_by`            INT UNSIGNED     NULL DEFAULT NULL COMMENT 'FK to users',
  `created_at`           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`curfew_id`),
  UNIQUE KEY `uq_record_code` (`record_code`),
  KEY `idx_crf_resident` (`resident_id`),
  KEY `idx_crf_datetime` (`apprehension_datetime`),
  KEY `idx_crf_guardian` (`guardian_notified`),
  KEY `idx_crf_logged_by` (`logged_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Curfew violation log — minor apprehensions with guardian notification tracking';


-- ┌──────────────────────────────────────────────────────────────────────────┐
-- │ TABLE: audit_logs                                                        │
-- │ Purpose: Auto-populated by triggers — tracks all INSERT/UPDATE/DELETE   │
-- │ Source:  System requirement — PART 4 triggers write here               │
-- └──────────────────────────────────────────────────────────────────────────┘
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `log_id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `table_name`     VARCHAR(60)     NOT NULL COMMENT 'Which table was affected',
  `record_id`      INT UNSIGNED    NOT NULL COMMENT 'PK of the affected row',
  `action_type`    ENUM('INSERT','UPDATE','DELETE')
                                   NOT NULL,
  `changed_by`     INT UNSIGNED        NULL DEFAULT NULL COMMENT 'FK to users (if available in session context)',
  `old_values`     JSON                NULL COMMENT 'Snapshot of row BEFORE change (UPDATE/DELETE)',
  `new_values`     JSON                NULL COMMENT 'Snapshot of row AFTER change (INSERT/UPDATE)',
  `description`    VARCHAR(255)        NULL COMMENT 'Human-readable summary of the change',
  `ip_address`     VARCHAR(45)         NULL DEFAULT NULL COMMENT 'IPv4 or IPv6 of requestor',
  `logged_at`      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`log_id`),
  KEY `idx_audit_table` (`table_name`),
  KEY `idx_audit_record` (`record_id`),
  KEY `idx_audit_action` (`action_type`),
  KEY `idx_audit_changed_by` (`changed_by`),
  KEY `idx_audit_logged_at` (`logged_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='System audit trail — auto-populated by INSERT/UPDATE/DELETE triggers';


-- ┌──────────────────────────────────────────────────────────────────────────┐
-- │ TABLE: report_logs                                                       │
-- │ Purpose: Tracks which reports were generated, by whom, and when        │
-- │ Source:  script.js → generateReport(), exportDummy()                   │
-- └──────────────────────────────────────────────────────────────────────────┘
CREATE TABLE IF NOT EXISTS `report_logs` (
  `report_log_id`  INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `report_type`    VARCHAR(100)  NOT NULL COMMENT 'e.g. Blotter Summary Report',
  `filter_params`  JSON              NULL COMMENT 'Date range, purok, incident type filters used',
  `export_format`  ENUM('View','PDF','CSV','Excel')
                                 NOT NULL DEFAULT 'View',
  `generated_by`   INT UNSIGNED      NULL DEFAULT NULL COMMENT 'FK to users',
  `generated_at`   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`report_log_id`),
  KEY `idx_rptlog_type` (`report_type`),
  KEY `idx_rptlog_generated_by` (`generated_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Report generation log — tracks when and what reports were produced';


-- ─────────────────────────────────────────────────────────────
-- SECTION 3 — FOREIGN KEY CONSTRAINTS (ALTER TABLE)
-- ─────────────────────────────────────────────────────────────

-- users → roles
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_role`
    FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_users_question`
    FOREIGN KEY (`question_id`) REFERENCES `security_questions` (`question_id`)
    ON UPDATE CASCADE ON DELETE RESTRICT;

-- password_recovery_tokens → users
ALTER TABLE `password_recovery_tokens`
  ADD CONSTRAINT `fk_prt_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
    ON UPDATE CASCADE ON DELETE CASCADE;

-- residents → households, users
ALTER TABLE `residents`
  ADD CONSTRAINT `fk_residents_household`
    FOREIGN KEY (`household_id`) REFERENCES `households` (`household_id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  ADD CONSTRAINT `fk_residents_created_by`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
    ON UPDATE CASCADE ON DELETE SET NULL;

-- blotter_records → residents, users
ALTER TABLE `blotter_records`
  ADD CONSTRAINT `fk_blotter_complainant`
    FOREIGN KEY (`complainant_res_id`) REFERENCES `residents` (`resident_id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  ADD CONSTRAINT `fk_blotter_respondent`
    FOREIGN KEY (`respondent_res_id`) REFERENCES `residents` (`resident_id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  ADD CONSTRAINT `fk_blotter_filed_by`
    FOREIGN KEY (`filed_by`) REFERENCES `users` (`user_id`)
    ON UPDATE CASCADE ON DELETE SET NULL;

-- clearances → residents, users
ALTER TABLE `clearances`
  ADD CONSTRAINT `fk_clearances_resident`
    FOREIGN KEY (`resident_id`) REFERENCES `residents` (`resident_id`)
    ON UPDATE CASCADE ON DELETE SET NULL;


-- emergency_records → users
ALTER TABLE `emergency_records`
  ADD CONSTRAINT `fk_emergency_logged_by`
    FOREIGN KEY (`logged_by`) REFERENCES `users` (`user_id`)
    ON UPDATE CASCADE ON DELETE SET NULL;

-- curfew_records → residents, users
ALTER TABLE `curfew_records`
  ADD CONSTRAINT `fk_curfew_resident`
    FOREIGN KEY (`resident_id`) REFERENCES `residents` (`resident_id`)
    ON UPDATE CASCADE ON DELETE SET NULL,
  ADD CONSTRAINT `fk_curfew_logged_by`
    FOREIGN KEY (`logged_by`) REFERENCES `users` (`user_id`)
    ON UPDATE CASCADE ON DELETE SET NULL;

-- audit_logs → users (no FK cascade — logs must be preserved)
-- NOTE: Intentionally not enforcing FK on audit_logs.changed_by
-- to avoid cascade deletion removing audit history.

-- report_logs → users
ALTER TABLE `report_logs`
  ADD CONSTRAINT `fk_rptlog_generated_by`
    FOREIGN KEY (`generated_by`) REFERENCES `users` (`user_id`)
    ON UPDATE CASCADE ON DELETE SET NULL;


-- ─────────────────────────────────────────────────────────────
-- SECTION 4 — SAMPLE DATA (mirrors script.js mock datasets)
-- ─────────────────────────────────────────────────────────────

-- ── roles ──
INSERT INTO `roles` (`role_id`, `role_name`, `role_description`) VALUES
(1, 'Barangay Captain',   'Full system access, all modules, user management'),
(2, 'Barangay Secretary', 'Records management, clearance issuance, resident management'),
(3, 'Barangay Tanod',     'Emergency and curfew logging only'),
(4, 'Barangay Admin',     'General administration, limited reporting');

-- ── security_questions ──
INSERT INTO `security_questions` (`question_key`, `question_text`) VALUES
('pet',    'What was the name of your first pet?'),
('school', 'What elementary school did you attend?'),
('mother', 'What is your mother\'s maiden name?'),
('city',   'In what city were you born?');

-- ── households ──
INSERT INTO `households` (`household_code`, `purok`, `street_address`, `household_head`, `member_count`) VALUES
('HH-005', 'Purok 1', '22 Luna St.',           'Maria Santos',        3),
('HH-008', 'Purok 1', '88 Magsaysay Rd.',      'Rosario Castillo',    2),
('HH-012', 'Purok 2', '123 Rizal St.',          'Juan Dela Cruz',      4),
('HH-015', 'Purok 2', '51 Lawton St.',          'Eduardo Navarro',     5),
('HH-020', 'Purok 3', '78 Bonifacio Rd.',       'Roberto Reyes',       3),
('HH-025', 'Purok 3', '67 Laurel St.',          'Elena Torres',        2),
('HH-031', 'Purok 4', '9 Aguinaldo Lane',       'Lourdes Fernandez',   1),
('HH-033', 'Purok 4', '2 Burgos St.',           'Danilo Pascual',      2),
('HH-041', 'Purok 5', '56 Recto Blvd.',         'Ana Bautista',        4),
('HH-045', 'Purok 5', '14 Quezon Ave.',         'Miguel Villanueva',   3);

-- ── users ──
-- NOTE: In production, passwords MUST be stored using PHP's password_hash()
-- The values below use bcrypt-compatible placeholder hashes.
-- Replace with actual hash: password_hash('password123', PASSWORD_BCRYPT)
INSERT INTO `users`
  (`user_id`, `role_id`, `first_name`, `last_name`, `email`,
   `password_hash`, `question_id`, `security_answer`, `account_status`, `last_login`)
VALUES
(1, 2, 'Admin',  'User', 'admin@barangay.gov.ph',
  '$2y$12$examplehashplaceholderadminuser00001',
  1, 'brownie', 'Active', '2025-04-20 08:15:00'),
(2, 2, 'Jane',   'Doe',  'secretary@barangay.gov.ph',
  '$2y$12$examplehashplaceholdersecretary0002',
  2, 'liceo',   'Active', '2025-04-19 14:30:00');

-- ── residents (12 records from script.js mock data) ──
INSERT INTO `residents`
  (`resident_code`, `household_id`, `first_name`, `last_name`, `date_of_birth`,
   `sex`, `civil_status`, `purok`, `street_address`, `occupation`,
   `contact_number`, `resident_status`, `created_by`)
VALUES
('RES-001', 3,  'Juan',     'Dela Cruz',  '1985-03-12', 'Male',   'Married',   'Purok 2', '123 Rizal St., Purok 2',         'Farmer',          '09171234567', 'Active',   1),
('RES-002', 1,  'Maria',    'Santos',     '1992-07-25', 'Female', 'Single',    'Purok 1', '45 Mabini Ave., Purok 1',         'Teacher',         '09281234567', 'Active',   1),
('RES-003', 5,  'Roberto',  'Reyes',      '1978-11-04', 'Male',   'Married',   'Purok 3', '78 Bonifacio Rd., Purok 3',       'Carpenter',       '09391234567', 'Active',   1),
('RES-004', 7,  'Lourdes',  'Fernandez',  '1960-02-18', 'Female', 'Widowed',   'Purok 4', '9 Aguinaldo Lane, Purok 4',       'Retired',         '09501234567', 'Active',   1),
('RES-005', 1,  'Carlo',    'Mendoza',    '2007-08-30', 'Male',   'Single',    'Purok 1', '22 Luna St., Purok 1',            'Student',         '09611234567', 'Active',   1),
('RES-006', 9,  'Ana',      'Bautista',   '1995-01-15', 'Female', 'Married',   'Purok 5', '56 Recto Blvd., Purok 5',         'Nurse',           '09721234567', 'Active',   1),
('RES-007', 3,  'Pedro',    'Garcia',     '1955-09-22', 'Male',   'Married',   'Purok 2', '33 Osmeña Circle, Purok 2',       'Retired',         '09831234567', 'Inactive', 1),
('RES-008', 6,  'Elena',    'Torres',     '2001-04-10', 'Female', 'Single',    'Purok 3', '67 Laurel St., Purok 3',          'Vendor',          '09941234567', 'Active',   1),
('RES-009', 10, 'Miguel',   'Villanueva', '1970-12-01', 'Male',   'Married',   'Purok 5', '14 Quezon Ave., Purok 5',         'Jeepney Driver',  '09051234567', 'Active',   1),
('RES-010', 2,  'Rosario',  'Castillo',   '1988-06-19', 'Female', 'Separated', 'Purok 1', '88 Magsaysay Rd., Purok 1',       'Dressmaker',      '09161234567', 'Active',   1),
('RES-011', 8,  'Danilo',   'Pascual',    '1940-03-05', 'Male',   'Widowed',   'Purok 4', '2 Burgos St., Purok 4',           'Retired',         '09271234567', 'Active',   1),
('RES-012', 4,  'Carla',    'Navarro',    '2010-11-27', 'Female', 'Single',    'Purok 2', '51 Lawton St., Purok 2',          'Student',         '09381234567', 'Active',   1);

-- ── blotter_records (7 records from script.js) ──
INSERT INTO `blotter_records`
  (`blotter_code`, `complaint_type`, `complainant_name`, `complainant_res_id`,
   `respondent_name`, `respondent_res_id`, `incident_datetime`, `incident_location`,
   `narrative`, `case_status`, `filed_by`)
VALUES
('BLT-2025-001', 'Domestic Dispute',  'Maria Santos',    2,    'Jose Santos',      NULL, '2025-04-10 14:30:00', 'Purok 1, Mabini Ave.',             'Verbal altercation between spouses escalating to physical threats.',              'Under Investigation', 1),
('BLT-2025-002', 'Noise Complaint',   'Ana Bautista',    6,    'Unknown Party',    NULL, '2025-04-09 22:15:00', 'Purok 5, Near Barangay Hall',       'Loud music disturbing neighbors past 10 PM.',                                     'Settled',             1),
('BLT-2025-003', 'Physical Injury',   'Pedro Garcia',    7,    'Ramon Cruz',       NULL, '2025-04-08 18:00:00', 'Purok 2, Osmeña Circle',            'Complainant sustained bruises after an altercation over boundary dispute.',       'Active',              1),
('BLT-2025-004', 'Theft',             'Roberto Reyes',   3,    'Unknown',          NULL, '2025-04-07 06:00:00', 'Purok 3, Construction Site',        'Tools worth approx. PHP 5,000 stolen overnight.',                                 'Active',              1),
('BLT-2025-005', 'Property Damage',   'Lourdes Fernandez',4,   'Barangay Youth',   NULL, '2025-04-05 20:00:00', 'Purok 4, Aguinaldo Lane',           'Vandalism on property fence and gate.',                                            'Settled',             1),
('BLT-2025-006', 'Trespassing',       'Miguel Villanueva',9,   'Unnamed Individual',NULL,'2025-04-03 13:45:00', 'Purok 5, Quezon Ave.',              'Unknown person repeatedly enters private property without permission.',            'Active',              1),
('BLT-2025-007', 'Domestic Dispute',  'Elena Torres',    8,    'Karl Torres',      NULL, '2025-04-01 09:30:00', 'Purok 3, Laurel St.',               'Sibling dispute over inheritance matter resulting in threats.',                    'Under Investigation', 2);

-- ── clearances (7 records from script.js) ──
INSERT INTO `clearances`
  (`control_number`, `resident_id`, `requestor_name`, `document_type`,
   `purpose`, `date_issued`, `fee_amount`, `clearance_status`)
VALUES
('CLR-2025-0089', 1,  'Juan Dela Cruz',    'Barangay Clearance',       'Employment',               '2025-04-18', 50.00,  'Issued'),
('CLR-2025-0090', 2,  'Maria Santos',      'Certificate of Residency', 'Scholarship Application',  '2025-04-17',  0.00,  'Issued'),
('CLR-2025-0091', 6,  'Ana Bautista',      'Good Moral Certificate',   'Nursing Board Exam',       '2025-04-16', 30.00,  'Issued'),
('CLR-2025-0092', 3,  'Roberto Reyes',     'Business Clearance',       'Sari-Sari Store Permit',   '2025-04-15', 200.00, 'Issued'),
('CLR-2025-0093', 8,  'Elena Torres',      'Certificate of Indigency', 'Hospital Assistance',      '2025-04-14',  0.00,  'Issued'),
('CLR-2025-0094', 10, 'Rosario Castillo',  'Barangay Clearance',       'Loan Application',         '2025-04-13', 50.00,  'Pending'),
('CLR-2025-0095', 5,  'Carlo Mendoza',     'Certificate of Residency', 'Senior High Enrollment',   '2025-04-12',  0.00,  'Issued');

-- ── emergency_records (3 records from script.js) ──
INSERT INTO `emergency_records`
  (`incident_code`, `incident_type`, `incident_datetime`, `location`,
   `description`, `responders`, `action_taken`, `incident_status`, `logged_by`)
VALUES
('EMG-2025-001', 'Fire',     '2025-04-12 03:15:00', 'Purok 3, Near Public Market',
  'Minor house fire, quickly contained. No casualties.',
  'BFP, BDRRMC, Barangay Tanod',
  'Fire extinguished. Affected family relocated to evacuation center.',
  'Resolved', 1),
('EMG-2025-002', 'Flood',    '2025-04-08 16:00:00', 'Purok 1, Low-lying Area',
  'Flash flood following heavy rain. 3 households affected.',
  'BDRRMC, Barangay Officials',
  'Residents evacuated. DSWD notified for relief assistance.',
  'Resolved', 1),
('EMG-2025-003', 'Accident', '2025-04-15 07:30:00', 'Purok 5, Quezon Ave. corner Recto',
  'Vehicular accident involving motorcycle and tricycle.',
  'Barangay Tanod, PNP',
  'Injured transported to nearest hospital. Investigation ongoing.',
  'Ongoing', 2);

-- ── curfew_records (5 records from script.js) ──
INSERT INTO `curfew_records`
  (`record_code`, `violator_name`, `resident_id`, `violator_age`,
   `apprehension_datetime`, `location`, `action_taken`, `guardian_notified`, `logged_by`)
VALUES
('CRF-2025-001', 'Carlo Mendoza',               5,    17, '2025-04-14 22:45:00', 'Purok 1, Near Basketball Court', 'Released to parent/guardian',                          'Yes',  1),
('CRF-2025-002', 'Carla Navarro',               12,   14, '2025-04-13 23:10:00', 'Purok 2, Street Corner',         'Released to parent. Warning issued.',                   'Yes',  1),
('CRF-2025-003', 'Unknown Minor (Male, ~16)',    NULL, 16, '2025-04-12 23:55:00', 'Purok 4, Abandoned Lot',         'Held at barangay hall until guardian arrived.',         'Yes',  2),
('CRF-2025-004', 'Ricky Lim',                   NULL, 15, '2025-04-10 22:30:00', 'Purok 3, Video Game Shop',       'Parents notified. Received verbal warning.',            'Yes',  1),
('CRF-2025-005', 'Jay Valdez',                  NULL, 17, '2025-04-07 01:15:00', 'Purok 5, Near Highway',          'Detained overnight. Released to uncle in morning.',     'No',   2);


-- ─────────────────────────────────────────────────────────────
-- SECTION 5 — TRIGGERS
-- ─────────────────────────────────────────────────────────────
-- Strategy: Each major table gets INSERT/UPDATE/DELETE triggers.
-- Triggers capture old_values and new_values as JSON objects.
-- The description column provides a human-readable summary.
-- ─────────────────────────────────────────────────────────────

DELIMITER $$

-- ══════════════════════════════════════════════
-- TRIGGER GROUP A — residents table
-- ══════════════════════════════════════════════

-- A1: After INSERT on residents
CREATE TRIGGER `trg_residents_after_insert`
AFTER INSERT ON `residents`
FOR EACH ROW
BEGIN
  INSERT INTO `audit_logs`
    (`table_name`, `record_id`, `action_type`, `changed_by`, `new_values`, `description`)
  VALUES (
    'residents',
    NEW.resident_id,
    'INSERT',
    NEW.created_by,
    JSON_OBJECT(
      'resident_code',  NEW.resident_code,
      'first_name',     NEW.first_name,
      'last_name',      NEW.last_name,
      'date_of_birth',  NEW.date_of_birth,
      'sex',            NEW.sex,
      'purok',          NEW.purok,
      'civil_status',   NEW.civil_status,
      'occupation',     NEW.occupation,
      'contact_number', NEW.contact_number,
      'resident_status',NEW.resident_status
    ),
    CONCAT('New resident added: ', NEW.first_name, ' ', NEW.last_name,
           ' (', NEW.resident_code, ') — Purok: ', NEW.purok)
  );
END$$

-- A2: After UPDATE on residents
CREATE TRIGGER `trg_residents_after_update`
AFTER UPDATE ON `residents`
FOR EACH ROW
BEGIN
  INSERT INTO `audit_logs`
    (`table_name`, `record_id`, `action_type`, `old_values`, `new_values`, `description`)
  VALUES (
    'residents',
    NEW.resident_id,
    'UPDATE',
    JSON_OBJECT(
      'first_name',      OLD.first_name,
      'last_name',       OLD.last_name,
      'civil_status',    OLD.civil_status,
      'purok',           OLD.purok,
      'occupation',      OLD.occupation,
      'contact_number',  OLD.contact_number,
      'resident_status', OLD.resident_status
    ),
    JSON_OBJECT(
      'first_name',      NEW.first_name,
      'last_name',       NEW.last_name,
      'civil_status',    NEW.civil_status,
      'purok',           NEW.purok,
      'occupation',      NEW.occupation,
      'contact_number',  NEW.contact_number,
      'resident_status', NEW.resident_status
    ),
    CONCAT('Resident updated: ', NEW.first_name, ' ', NEW.last_name,
           ' (', NEW.resident_code, ') — Status: ', OLD.resident_status, ' → ', NEW.resident_status)
  );
END$$

-- A3: Before DELETE on residents (archive before row is gone)
CREATE TRIGGER `trg_residents_before_delete`
BEFORE DELETE ON `residents`
FOR EACH ROW
BEGIN
  INSERT INTO `audit_logs`
    (`table_name`, `record_id`, `action_type`, `old_values`, `description`)
  VALUES (
    'residents',
    OLD.resident_id,
    'DELETE',
    JSON_OBJECT(
      'resident_code',  OLD.resident_code,
      'first_name',     OLD.first_name,
      'last_name',      OLD.last_name,
      'date_of_birth',  OLD.date_of_birth,
      'sex',            OLD.sex,
      'purok',          OLD.purok,
      'civil_status',   OLD.civil_status,
      'occupation',     OLD.occupation,
      'contact_number', OLD.contact_number,
      'resident_status',OLD.resident_status
    ),
    CONCAT('Resident DELETED: ', OLD.first_name, ' ', OLD.last_name,
           ' (', OLD.resident_code, ')')
  );
END$$

-- ══════════════════════════════════════════════
-- TRIGGER GROUP B — blotter_records table
-- ══════════════════════════════════════════════

-- B1: After INSERT on blotter_records
CREATE TRIGGER `trg_blotter_after_insert`
AFTER INSERT ON `blotter_records`
FOR EACH ROW
BEGIN
  INSERT INTO `audit_logs`
    (`table_name`, `record_id`, `action_type`, `changed_by`, `new_values`, `description`)
  VALUES (
    'blotter_records',
    NEW.blotter_id,
    'INSERT',
    NEW.filed_by,
    JSON_OBJECT(
      'blotter_code',      NEW.blotter_code,
      'complaint_type',    NEW.complaint_type,
      'complainant_name',  NEW.complainant_name,
      'respondent_name',   NEW.respondent_name,
      'incident_datetime', NEW.incident_datetime,
      'location',          NEW.incident_location,
      'case_status',       NEW.case_status
    ),
    CONCAT('New blotter filed: ', NEW.blotter_code, ' — ',
           NEW.complaint_type, ' | ', NEW.complainant_name,
           ' vs ', NEW.respondent_name)
  );
END$$

-- B2: After UPDATE on blotter_records
CREATE TRIGGER `trg_blotter_after_update`
AFTER UPDATE ON `blotter_records`
FOR EACH ROW
BEGIN
  INSERT INTO `audit_logs`
    (`table_name`, `record_id`, `action_type`, `old_values`, `new_values`, `description`)
  VALUES (
    'blotter_records',
    NEW.blotter_id,
    'UPDATE',
    JSON_OBJECT(
      'case_status',       OLD.case_status,
      'complainant_name',  OLD.complainant_name,
      'respondent_name',   OLD.respondent_name,
      'incident_location', OLD.incident_location
    ),
    JSON_OBJECT(
      'case_status',       NEW.case_status,
      'complainant_name',  NEW.complainant_name,
      'respondent_name',   NEW.respondent_name,
      'incident_location', NEW.incident_location
    ),
    CONCAT('Blotter updated: ', NEW.blotter_code,
           ' — Status: ', OLD.case_status, ' → ', NEW.case_status)
  );
END$$

-- B3: Before DELETE on blotter_records
CREATE TRIGGER `trg_blotter_before_delete`
BEFORE DELETE ON `blotter_records`
FOR EACH ROW
BEGIN
  INSERT INTO `audit_logs`
    (`table_name`, `record_id`, `action_type`, `old_values`, `description`)
  VALUES (
    'blotter_records',
    OLD.blotter_id,
    'DELETE',
    JSON_OBJECT(
      'blotter_code',      OLD.blotter_code,
      'complaint_type',    OLD.complaint_type,
      'complainant_name',  OLD.complainant_name,
      'respondent_name',   OLD.respondent_name,
      'incident_datetime', OLD.incident_datetime,
      'case_status',       OLD.case_status
    ),
    CONCAT('Blotter DELETED: ', OLD.blotter_code, ' — ',
           OLD.complaint_type, ' | ', OLD.complainant_name, ' vs ', OLD.respondent_name)
  );
END$$

-- ══════════════════════════════════════════════
-- TRIGGER GROUP C — clearances table
-- ══════════════════════════════════════════════

-- C1: After INSERT on clearances
CREATE TRIGGER `trg_clearances_after_insert`
AFTER INSERT ON `clearances`
FOR EACH ROW
BEGIN
  INSERT INTO `audit_logs`
    (`table_name`, `record_id`, `action_type`, `changed_by`, `new_values`, `description`)
  VALUES (
    'clearances',
    NEW.clearance_id,
    'INSERT',
    NULL,
    JSON_OBJECT(
      'control_number',   NEW.control_number,
      'requestor_name',   NEW.requestor_name,
      'document_type',    NEW.document_type,
      'purpose',          NEW.purpose,
      'date_issued',      NEW.date_issued,
      'fee_amount',       NEW.fee_amount,
      'clearance_status', NEW.clearance_status
    ),
    CONCAT('Clearance issued: ', NEW.control_number, ' to ', NEW.requestor_name)
  );
END$$

-- C2: After UPDATE on clearances
CREATE TRIGGER `trg_clearances_after_update`
AFTER UPDATE ON `clearances`
FOR EACH ROW
BEGIN
  INSERT INTO `audit_logs`
    (`table_name`, `record_id`, `action_type`, `old_values`, `new_values`, `description`)
  VALUES (
    'clearances',
    NEW.clearance_id,
    'UPDATE',
    JSON_OBJECT('clearance_status', OLD.clearance_status, 'remarks', OLD.remarks),
    JSON_OBJECT('clearance_status', NEW.clearance_status, 'remarks', NEW.remarks),
    CONCAT('Clearance updated: ', NEW.control_number,
           ' — Status: ', OLD.clearance_status, ' → ', NEW.clearance_status)
  );
END$$

-- C3: Before DELETE on clearances
CREATE TRIGGER `trg_clearances_before_delete`
BEFORE DELETE ON `clearances`
FOR EACH ROW
BEGIN
  INSERT INTO `audit_logs`
    (`table_name`, `record_id`, `action_type`, `old_values`, `description`)
  VALUES (
    'clearances',
    OLD.clearance_id,
    'DELETE',
    JSON_OBJECT(
      'control_number',   OLD.control_number,
      'requestor_name',   OLD.requestor_name,
      'document_type',    OLD.document_type,
      'date_issued',      OLD.date_issued,
      'clearance_status', OLD.clearance_status
    ),
    CONCAT('Clearance DELETED: ', OLD.control_number,
           ' — ', OLD.document_type, ' for ', OLD.requestor_name)
  );
END$$

-- ══════════════════════════════════════════════
-- TRIGGER GROUP D — users table (account management)
-- ══════════════════════════════════════════════

-- D1: After UPDATE on users (account status changes, profile updates)
CREATE TRIGGER `trg_users_after_update`
AFTER UPDATE ON `users`
FOR EACH ROW
BEGIN
  INSERT INTO `audit_logs`
    (`table_name`, `record_id`, `action_type`, `old_values`, `new_values`, `description`)
  VALUES (
    'users',
    NEW.user_id,
    'UPDATE',
    JSON_OBJECT(
      'account_status', OLD.account_status,
      'role_id',        OLD.role_id,
      'first_name',     OLD.first_name,
      'last_name',      OLD.last_name,
      'email',          OLD.email
    ),
    JSON_OBJECT(
      'account_status', NEW.account_status,
      'role_id',        NEW.role_id,
      'first_name',     NEW.first_name,
      'last_name',      NEW.last_name,
      'email',          NEW.email
    ),
    CONCAT('User account updated: ', NEW.email,
           ' — Status: ', OLD.account_status, ' → ', NEW.account_status)
  );
END$$

-- ══════════════════════════════════════════════
-- TRIGGER GROUP E — emergency_records
-- ══════════════════════════════════════════════

-- E1: After INSERT on emergency_records
CREATE TRIGGER `trg_emergency_after_insert`
AFTER INSERT ON `emergency_records`
FOR EACH ROW
BEGIN
  INSERT INTO `audit_logs`
    (`table_name`, `record_id`, `action_type`, `changed_by`, `new_values`, `description`)
  VALUES (
    'emergency_records',
    NEW.emergency_id,
    'INSERT',
    NEW.logged_by,
    JSON_OBJECT(
      'incident_code', NEW.incident_code,
      'incident_type', NEW.incident_type,
      'location',      NEW.location,
      'datetime',      NEW.incident_datetime,
      'status',        NEW.incident_status
    ),
    CONCAT('Emergency logged: ', NEW.incident_code, ' — ',
           NEW.incident_type, ' at ', NEW.location)
  );
END$$

-- E2: Before DELETE on emergency_records
CREATE TRIGGER `trg_emergency_before_delete`
BEFORE DELETE ON `emergency_records`
FOR EACH ROW
BEGIN
  INSERT INTO `audit_logs`
    (`table_name`, `record_id`, `action_type`, `old_values`, `description`)
  VALUES (
    'emergency_records',
    OLD.emergency_id,
    'DELETE',
    JSON_OBJECT(
      'incident_code',    OLD.incident_code,
      'incident_type',    OLD.incident_type,
      'location',         OLD.location,
      'incident_datetime',OLD.incident_datetime,
      'incident_status',  OLD.incident_status
    ),
    CONCAT('Emergency DELETED: ', OLD.incident_code, ' — ',
           OLD.incident_type, ' at ', OLD.location)
  );
END$$

-- ══════════════════════════════════════════════
-- TRIGGER GROUP F — curfew_records
-- ══════════════════════════════════════════════

-- F1: After INSERT on curfew_records
CREATE TRIGGER `trg_curfew_after_insert`
AFTER INSERT ON `curfew_records`
FOR EACH ROW
BEGIN
  INSERT INTO `audit_logs`
    (`table_name`, `record_id`, `action_type`, `changed_by`, `new_values`, `description`)
  VALUES (
    'curfew_records',
    NEW.curfew_id,
    'INSERT',
    NEW.logged_by,
    JSON_OBJECT(
      'record_code',          NEW.record_code,
      'violator_name',        NEW.violator_name,
      'violator_age',         NEW.violator_age,
      'apprehension_datetime',NEW.apprehension_datetime,
      'location',             NEW.location,
      'guardian_notified',    NEW.guardian_notified
    ),
    CONCAT('Curfew violation logged: ', NEW.record_code, ' — ',
           NEW.violator_name, ' (Age ', NEW.violator_age, ') at ', NEW.location)
  );
END$$

-- F2: Before DELETE on curfew_records
CREATE TRIGGER `trg_curfew_before_delete`
BEFORE DELETE ON `curfew_records`
FOR EACH ROW
BEGIN
  INSERT INTO `audit_logs`
    (`table_name`, `record_id`, `action_type`, `old_values`, `description`)
  VALUES (
    'curfew_records',
    OLD.curfew_id,
    'DELETE',
    JSON_OBJECT(
      'record_code',       OLD.record_code,
      'violator_name',     OLD.violator_name,
      'violator_age',      OLD.violator_age,
      'location',          OLD.location,
      'guardian_notified', OLD.guardian_notified
    ),
    CONCAT('Curfew record DELETED: ', OLD.record_code, ' — ', OLD.violator_name)
  );
END$$

DELIMITER ;


-- ─────────────────────────────────────────────────────────────
-- SECTION 6 — VIEWS (3 report views)
-- ─────────────────────────────────────────────────────────────

-- ┌────────────────────────────────────────────────────────────────┐
-- │ VIEW 1: vw_resident_demographics                               │
-- │ Purpose: Resident Demographics Report                          │
-- │ Source:  script.js → generateReport() 'Resident Demographics' │
-- │ Covers:  age (computed), sex, purok, civil_status, status     │
-- └────────────────────────────────────────────────────────────────┘
CREATE OR REPLACE VIEW `vw_resident_demographics` AS
SELECT
  r.resident_id,
  r.resident_code,
  CONCAT(r.first_name,
         IF(r.middle_name IS NOT NULL, CONCAT(' ', r.middle_name, ' '), ' '),
         r.last_name)                                          AS full_name,
  r.date_of_birth,
  TIMESTAMPDIFF(YEAR, r.date_of_birth, CURDATE())             AS computed_age,
  CASE
    WHEN TIMESTAMPDIFF(YEAR, r.date_of_birth, CURDATE()) < 18  THEN 'Minor (0–17)'
    WHEN TIMESTAMPDIFF(YEAR, r.date_of_birth, CURDATE()) < 60  THEN 'Adult (18–59)'
    ELSE 'Senior Citizen (60+)'
  END                                                          AS age_group,
  r.sex,
  r.civil_status,
  r.purok,
  r.street_address,
  r.occupation,
  r.contact_number,
  r.resident_status,
  h.household_code,
  h.household_head
FROM `residents` r
LEFT JOIN `households` h ON r.household_id = h.household_id
ORDER BY r.purok, r.last_name, r.first_name;


-- ┌──────────────────────────────────────────────────────────────────┐
-- │ VIEW 2: vw_blotter_case_summary                                  │
-- │ Purpose: Blotter Case Summary Report                             │
-- │ Source:  script.js → generateReport() 'Blotter Summary Report'  │
-- │ Covers:  case status counts, type breakdown, parties             │
-- └──────────────────────────────────────────────────────────────────┘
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


-- ┌──────────────────────────────────────────────────────────────────────┐
-- │ VIEW 3: vw_clearance_issuance_report                                 │
-- │ Purpose: Clearance Issuance Report                                   │
-- │ Source:  script.js → generateReport() 'Clearance Issuance Report'   │
-- │ Covers:  total issued, pending, cancelled, fees collected            │
-- └──────────────────────────────────────────────────────────────────────┘
CREATE OR REPLACE VIEW `vw_clearance_issuance_report` AS
SELECT
  c.clearance_id,
  c.control_number,
  c.requestor_name,
  res.resident_code,
  res.purok                AS requestor_purok,
  c.document_type,
  c.purpose,
  c.date_issued,
  MONTHNAME(c.date_issued) AS issued_month,
  YEAR(c.date_issued)      AS issued_year,
  c.fee_amount,
  c.clearance_status,

  c.remarks,
  c.created_at
FROM `clearances` c
LEFT JOIN `residents` res ON c.resident_id  = res.resident_id
ORDER BY c.date_issued DESC, c.control_number DESC;


-- ─────────────────────────────────────────────────────────────
-- SECTION 7 — STORED PROCEDURE
-- ─────────────────────────────────────────────────────────────

DELIMITER $$

-- ┌────────────────────────────────────────────────────────────────────────┐
-- │ PROCEDURE: GenerateMonthlyIncidentReport                               │
-- │ Purpose: Return all blotter AND emergency records for a given month    │
-- │ Source:  script.js → generateReport() with date filters rpt-from/to  │
-- │ Usage:   CALL GenerateMonthlyIncidentReport(4, 2025);                 │
-- └────────────────────────────────────────────────────────────────────────┘
CREATE PROCEDURE `GenerateMonthlyIncidentReport`(
  IN p_month  TINYINT,   -- Month number: 1 = January, 12 = December
  IN p_year   YEAR       -- 4-digit year: e.g. 2025
)
BEGIN
  DECLARE v_start_date DATE;
  DECLARE v_end_date   DATE;

  -- Calculate the first and last day of the given month
  SET v_start_date = DATE(CONCAT(p_year, '-', LPAD(p_month, 2, '0'), '-01'));
  SET v_end_date   = LAST_DAY(v_start_date);

  -- ── Result Set 1: Blotter Records for the month ──────────────────────
  SELECT
    'Blotter'                          AS record_source,
    b.blotter_code                     AS record_code,
    b.complaint_type                   AS incident_type,
    b.complainant_name                 AS primary_party,
    b.respondent_name                  AS secondary_party,
    b.incident_datetime                AS incident_datetime,
    b.incident_location                AS location,
    b.case_status                      AS current_status,
    b.narrative                        AS details
  FROM `blotter_records` b
  WHERE DATE(b.incident_datetime) BETWEEN v_start_date AND v_end_date

  UNION ALL

  -- ── Result Set 2: Emergency Records for the month ────────────────────
  SELECT
    'Emergency'                        AS record_source,
    e.incident_code                    AS record_code,
    e.incident_type                    AS incident_type,
    e.responders                       AS primary_party,
    NULL                               AS secondary_party,
    e.incident_datetime                AS incident_datetime,
    e.location                         AS location,
    e.incident_status                  AS current_status,
    e.description                      AS details
  FROM `emergency_records` e
  WHERE DATE(e.incident_datetime) BETWEEN v_start_date AND v_end_date

  ORDER BY incident_datetime DESC;

  -- ── Summary totals ───────────────────────────────────────────────────
  SELECT
    p_month                            AS report_month,
    p_year                             AS report_year,
    MONTHNAME(v_start_date)            AS month_name,
    (
      SELECT COUNT(*) FROM `blotter_records`
      WHERE DATE(incident_datetime) BETWEEN v_start_date AND v_end_date
    )                                  AS blotter_count,
    (
      SELECT COUNT(*) FROM `emergency_records`
      WHERE DATE(incident_datetime) BETWEEN v_start_date AND v_end_date
    )                                  AS emergency_count,
    (
      SELECT COUNT(*) FROM `blotter_records`
      WHERE DATE(incident_datetime) BETWEEN v_start_date AND v_end_date
        AND case_status IN ('Active','Under Investigation')
    )                                  AS open_cases,
    (
      SELECT COUNT(*) FROM `blotter_records`
      WHERE DATE(incident_datetime) BETWEEN v_start_date AND v_end_date
        AND case_status IN ('Settled','Dismissed')
    )                                  AS closed_cases;
END$$

DELIMITER ;


-- ─────────────────────────────────────────────────────────────
-- SECTION 8 — STORED FUNCTION
-- ─────────────────────────────────────────────────────────────

DELIMITER $$

-- ┌────────────────────────────────────────────────────────────────────────┐
-- │ FUNCTION: GetResidentAge                                               │
-- │ Purpose:  Compute a resident's exact age from date_of_birth           │
-- │ Source:   script.js → calcAge(dob) — replaces JS client-side logic   │
-- │ Usage:    SELECT GetResidentAge('1985-03-12');  → returns 40          │
-- │           SELECT resident_code, GetResidentAge(date_of_birth) AS age  │
-- │             FROM residents;                                            │
-- └────────────────────────────────────────────────────────────────────────┘
CREATE FUNCTION `GetResidentAge`(p_dob DATE)
RETURNS TINYINT UNSIGNED
DETERMINISTIC
READS SQL DATA
COMMENT 'Returns exact age in years computed from date of birth against today'
BEGIN
  DECLARE v_age TINYINT UNSIGNED;

  IF p_dob IS NULL THEN
    RETURN NULL;
  END IF;

  -- TIMESTAMPDIFF correctly handles year boundary (birthday not yet reached this year)
  SET v_age = TIMESTAMPDIFF(YEAR, p_dob, CURDATE());

  RETURN v_age;
END$$

DELIMITER ;


-- ─────────────────────────────────────────────────────────────
-- QUICK VERIFICATION QUERIES (run after full import)
-- ─────────────────────────────────────────────────────────────
-- SELECT * FROM vw_resident_demographics;
-- SELECT * FROM vw_blotter_case_summary;
-- SELECT * FROM vw_clearance_issuance_report;
-- CALL GenerateMonthlyIncidentReport(4, 2025);
-- SELECT resident_code, CONCAT(first_name,' ',last_name) AS name,
--        GetResidentAge(date_of_birth) AS age FROM residents;
-- SELECT * FROM audit_logs ORDER BY logged_at DESC LIMIT 20;
-- ─────────────────────────────────────────────────────────────

-- ═══════════════════════════════════════════════════════════════
-- END OF bisms_database.sql
-- ═══════════════════════════════════════════════════════════════
