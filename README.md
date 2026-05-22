BarangayHub - Administrative Management System

BarangayHub is a web-based system used to manage barangay operations such as resident records, incident reports, curfew violations, document issuance, user management, and audit logs.

This is a redesigned version of the original EDP-Activity-7-main project. The system has been rebuilt into a more structured and maintainable application using PHP, MySQL, Vanilla JavaScript, and custom CSS.

Overview of Improvements

Data Structure
Original: Residents and system users were loosely connected, causing duplicate and inconsistent records.
Current: Residents and system users are separated into proper relational tables.

Roles and Permissions
Original: Roles were hardcoded.
Current: Role-Based Access Control (RBAC) with configurable permissions per module.

Permissions Management
Original: No centralized access control.
Current: Permissions matrix allows configuration per module.

Security Handling
Original: Weak session and endpoint protection.
Current: Server-side validation is enforced on every request.

Audit Logging
Original: No tracking of actions.
Current: Centralized audit log records create, update, delete, and view actions with timestamps and user details.

Household Module
Original: Cluttered layout with redundant fields.
Current: Simplified layout using modal-based household member viewing.

Toolbar System
Original: Inconsistent filters and separate inputs per module.
Current: Unified toolbar with search, filters, sorting, and bulk actions.

Incident and Curfew Data
Original: Flat structure without relationships.
Current: Relational structure linking incidents, violators, and officials.

Reporting Export
Original: Limited or broken export system.
Current: Stable export system using PhpSpreadsheet with filter support.

System Architecture Improvements

Unified Toolbar System
All modules use a shared toolbar with the following features:

Search with debounce
Sorting (alphabetical, date-based, custom filters)
Filtering per module
Bulk actions using checkboxes
Export based on active filters

Permissions System

Role-Based Access Control (RBAC)
Permissions stored per role in structured format
Each module has rules for view, create, edit, delete, export
Server-side validation is required for every request

Example:

if (!hasPermission('residents_create')) {
sendResponse(false, [], 'Unauthorized action.');
}

Audit Logging
All system activity is recorded in a central audit log.

Tracked actions:

Create
Update
Delete
View

Each log entry includes:

User ID
Action type
Module
Timestamp

User Roles

Barangay Admin
Full access to all modules including system settings and permissions.

Barangay Secretary
Standard access for operations such as residents, incidents, and document issuance. No access to system configuration.

Project Structure

EDP-Activity-7/
├── api/
│ ├── auth/
│ ├── system/
│ ├── residents/
│ └── reports/
├── assets/
│ ├── css/
│ └── js/
├── database/
├── templates/
└── index.php

Setup Instructions

Place project in XAMPP directory
C:\xampp\htdocs\EDP-Activity-7
Start Apache and MySQL using XAMPP Control Panel
Create database (example: bisms_db)
Import database/barangayhub.sql
Run migrations in browser:
/database/alter_db_v3.php
/database/alter_db_v4.php
/database/alter_db_v5.php
/database/alter_db_v6.php
/database/alter_db_v7.php
Open system in browser
http://localhost/EDP-Activity-7/

Login using default admin credentials