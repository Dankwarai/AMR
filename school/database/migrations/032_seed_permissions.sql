-- ============================================================
-- Migration 032: Seed Permissions for RBAC
-- Populates the permissions + role_permissions tables
-- ============================================================

-- ── CLEAR EXISTING (safe because FK is CASCADE) ──
DELETE FROM role_permissions;
DELETE FROM permissions;

-- ── PERMISSION CATEGORIES ──
-- Each follows the pattern: {module}.{action}
-- Actions: view, create, edit, delete, approve, export, print, manage

INSERT IGNORE INTO permissions (name) VALUES

-- Dashboard
('dashboard.view'),

-- Students
('students.view'), ('students.create'), ('students.edit'), ('students.delete'),
('students.promote'), ('students.import'), ('students.export'), ('students.archive'),

-- Teachers
('teachers.view'), ('teachers.create'), ('teachers.edit'), ('teachers.delete'),
('teachers.assign_subjects'),

-- Classes
('classes.view'), ('classes.create'), ('classes.edit'), ('classes.delete'),
('classes.assign_master'),

-- Subjects
('subjects.view'), ('subjects.create'), ('subjects.edit'), ('subjects.delete'),

-- Results
('results.view'), ('results.create'), ('results.edit'), ('results.delete'),
('results.approve'), ('results.export'), ('results.print'),

-- Exams (CBT)
('exams.view'), ('exams.create'), ('exams.edit'), ('exams.delete'),
('exams.manage_questions'), ('exams.grade'),

-- Attendance
('attendance.view'), ('attendance.mark'), ('attendance.export'),

-- Timetable
('timetable.view'), ('timetable.create'), ('timetable.edit'), ('timetable.delete'),

-- Assignments
('assignments.view'), ('assignments.create'), ('assignments.edit'),
('assignments.grade'),

-- Finance - Core
('finance.dashboard'), ('finance.view_fees'), ('finance.manage_fees'),
('finance.view_payments'), ('finance.record_payment'), ('finance.refund'),
('finance.view_debtors'),

-- Finance - Salaries
('salaries.view'), ('salaries.create'), ('salaries.pay'),

-- Finance - Expenses
('expenses.view'), ('expenses.create'), ('expenses.approve'), ('expenses.pay'),

-- Finance - Ledger
('journal.view'), ('journal.create'), ('journal.post'),

-- Library
('library.view'), ('library.manage_books'), ('library.manage_borrows'),

-- Transport
('transport.view'), ('transport.manage_buses'), ('transport.manage_routes'),
('transport.allocate'),

-- Users & Roles
('users.view'), ('users.create'), ('users.edit'), ('users.delete'),
('users.manage_roles'), ('users.assign_permissions'),

-- Settings
('settings.view'), ('settings.edit'),
('settings.manage_sections'), ('settings.manage_sessions'), ('settings.manage_grading'),
('settings.manage_school_info'),

-- System
('system.audit_logs'), ('system.activity_log'), ('system.backup'),
('system.email_templates'), ('system.registrations'),

-- Alumni
('alumni.view'), ('alumni.restore'),

-- Reports
('reports.view'), ('reports.export'),

-- Section Management (super admin only)
('sections.manage'), ('campuses.manage'), ('organizations.manage')

ON DUPLICATE KEY UPDATE name = VALUES(name);

-- ── ROLE-PERMISSION MAPPINGS ──
-- Maps existing roles to permissions based on current $hasRole() patterns

SET @super_admin_id  = (SELECT id FROM roles WHERE name = 'super_admin' LIMIT 1);
SET @proprietor_id   = (SELECT id FROM roles WHERE name = 'proprietor' LIMIT 1);
SET @principal_id    = (SELECT id FROM roles WHERE name = 'principal' LIMIT 1);
SET @head_master_id  = (SELECT id FROM roles WHERE name = 'head_master' LIMIT 1);
SET @vp_id           = (SELECT id FROM roles WHERE name = 'vice_principal' LIMIT 1);
SET @teacher_id      = (SELECT id FROM roles WHERE name = 'teacher' LIMIT 1);
SET @accountant_id   = (SELECT id FROM roles WHERE name = 'accountant' LIMIT 1);
SET @exams_officer_id = (SELECT id FROM roles WHERE name = 'exams_officer' LIMIT 1);
SET @student_id      = (SELECT id FROM roles WHERE name = 'student' LIMIT 1);
SET @parent_id       = (SELECT id FROM roles WHERE name = 'parent' LIMIT 1);

-- Helper: assign all permissions from a list to a role
-- Super Admin: everything
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT @super_admin_id, id FROM permissions;

-- Proprietor: everything
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT @proprietor_id, id FROM permissions;

-- Principal / Head Master: full academic + finance (except system-critical)
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.role_id, p.id
FROM (SELECT @principal_id AS role_id UNION SELECT @head_master_id) r
CROSS JOIN permissions p
WHERE p.name NOT IN (
    'settings.manage_school_info',
    'users.manage_roles', 'users.assign_permissions',
    'system.backup', 'system.email_templates',
    'sections.manage', 'campuses.manage', 'organizations.manage',
    'system.audit_logs'
);

-- Vice Principal: academic viewing + management (no finance/settings)
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT @vp_id, p.id
FROM permissions p
WHERE p.name LIKE 'students.%'
   OR p.name LIKE 'teachers.%'
   OR p.name LIKE 'classes.%'
   OR p.name LIKE 'subjects.%'
   OR p.name LIKE 'attendance.%'
   OR p.name LIKE 'timetable.%'
   OR p.name LIKE 'results.%'
   OR p.name LIKE 'dashboard.view'
   OR p.name LIKE 'reports.%'
   OR p.name LIKE 'alumni.%'
   OR p.name IN ('assignments.create', 'assignments.edit', 'assignments.grade')
   OR p.name LIKE 'exams.%';

-- Accountant: finance only
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT @accountant_id, p.id
FROM permissions p
WHERE p.name LIKE 'finance.%'
   OR p.name LIKE 'expenses.view'
   OR p.name LIKE 'expenses.create'
   OR p.name LIKE 'salaries.view'
   OR p.name LIKE 'journal.view'
   OR p.name LIKE 'students.view'
   OR p.name LIKE 'dashboard.view'
   OR p.name LIKE 'reports.view';

-- Teacher: own subjects, attendance, assignments, results entry
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT @teacher_id, p.id
FROM permissions p
WHERE p.name IN (
    'dashboard.view',
    'results.create', 'results.view',
    'assignments.view', 'assignments.create', 'assignments.edit', 'assignments.grade',
    'attendance.view', 'attendance.mark',
    'timetable.view',
    'exams.view', 'exams.create', 'exams.manage_questions', 'exams.grade',
    'students.view',
    'subjects.view',
    'classes.view'
);

-- Exams Officer: exam management + results
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT @exams_officer_id, p.id
FROM permissions p
WHERE p.name LIKE 'exams.%'
   OR p.name LIKE 'results.view'
   OR p.name LIKE 'results.export'
   OR p.name LIKE 'dashboard.view'
   OR p.name LIKE 'reports.%';

-- Student: own data only
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT @student_id, p.id
FROM permissions p
WHERE p.name IN ('dashboard.view', 'results.view');

-- Parent: children data only
INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT @parent_id, p.id
FROM permissions p
WHERE p.name IN ('dashboard.view', 'results.view');
