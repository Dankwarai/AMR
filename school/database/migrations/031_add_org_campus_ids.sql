-- ============================================================
-- Migration 031: Add organization_id & campus_id to all tables
-- Every academic/finance table inherits org/campus scoping
-- ============================================================

-- ── USERS ──
ALTER TABLE users
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD INDEX idx_users_org (organization_id),
    ADD INDEX idx_users_campus (campus_id);
UPDATE users SET organization_id = 1;
ALTER TABLE users MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── CLASSES ──
ALTER TABLE classes
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD INDEX idx_classes_org (organization_id),
    ADD INDEX idx_classes_campus (campus_id);
UPDATE classes SET organization_id = 1;
ALTER TABLE classes MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── SUBJECTS ──
ALTER TABLE subjects
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD INDEX idx_subjects_org (organization_id),
    ADD INDEX idx_subjects_campus (campus_id);
UPDATE subjects SET organization_id = 1;
ALTER TABLE subjects MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── STUDENTS ──
ALTER TABLE students
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD INDEX idx_students_org (organization_id),
    ADD INDEX idx_students_campus (campus_id);
UPDATE students SET organization_id = 1;
ALTER TABLE students MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── GRADING_SCALES ──
ALTER TABLE grading_scales
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD INDEX idx_grading_org (organization_id),
    ADD INDEX idx_grading_campus (campus_id);
UPDATE grading_scales SET organization_id = 1;

-- ── FEE_STRUCTURES ──
ALTER TABLE fee_structures
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_fee_org (organization_id),
    ADD INDEX idx_fee_campus (campus_id),
    ADD INDEX idx_fee_section (section_id);

-- Backfill section_id for fee_structures from classes
UPDATE fee_structures fs
    JOIN classes c ON c.id = fs.class_id
    SET fs.section_id = c.section_id,
        fs.organization_id = COALESCE(c.organization_id, 1),
        fs.campus_id = c.campus_id;

ALTER TABLE fee_structures MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── PAYMENTS ──
ALTER TABLE payments
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_pay_org (organization_id),
    ADD INDEX idx_pay_campus (campus_id),
    ADD INDEX idx_pay_section (section_id);

-- Backfill section_id/org_id for payments from students
UPDATE payments p
    JOIN students st ON st.id = p.student_id
    SET p.section_id = st.section_id,
        p.organization_id = COALESCE(st.organization_id, 1),
        p.campus_id = st.campus_id;

ALTER TABLE payments MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── RESULTS ──
ALTER TABLE results
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_results_org (organization_id),
    ADD INDEX idx_results_campus (campus_id),
    ADD INDEX idx_results_section (section_id);

-- Backfill from students
UPDATE results r
    JOIN students st ON st.id = r.student_id
    SET r.section_id = st.section_id,
        r.organization_id = COALESCE(st.organization_id, 1),
        r.campus_id = st.campus_id;

ALTER TABLE results MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── EXAMS ──
ALTER TABLE exams
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_exams_org (organization_id),
    ADD INDEX idx_exams_campus (campus_id),
    ADD INDEX idx_exams_section (section_id);

-- Backfill from classes
UPDATE exams e
    JOIN classes c ON c.id = e.class_id
    SET e.section_id = c.section_id,
        e.organization_id = COALESCE(c.organization_id, 1),
        e.campus_id = c.campus_id;

ALTER TABLE exams MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── ATTENDANCE ──
ALTER TABLE attendance
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_att_org (organization_id),
    ADD INDEX idx_att_campus (campus_id),
    ADD INDEX idx_att_section (section_id);

-- Backfill from users (or classes via class_id)
UPDATE attendance a
    JOIN users u ON u.id = a.user_id
    SET a.organization_id = COALESCE(u.organization_id, 1),
        a.campus_id = u.campus_id,
        a.section_id = u.section_id;

ALTER TABLE attendance MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── ASSIGNMENTS ──
ALTER TABLE assignments
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_assign_org (organization_id),
    ADD INDEX idx_assign_campus (campus_id),
    ADD INDEX idx_assign_section (section_id);

-- Backfill from classes
UPDATE assignments a
    JOIN classes c ON c.id = a.class_id
    SET a.section_id = c.section_id,
        a.organization_id = COALESCE(c.organization_id, 1),
        a.campus_id = c.campus_id;

ALTER TABLE assignments MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── TIMETABLE ──
ALTER TABLE timetable
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_tt_org (organization_id),
    ADD INDEX idx_tt_campus (campus_id),
    ADD INDEX idx_tt_section (section_id);

-- Backfill from classes
UPDATE timetable t
    JOIN classes c ON c.id = t.class_id
    SET t.section_id = c.section_id,
        t.organization_id = COALESCE(c.organization_id, 1),
        t.campus_id = c.campus_id;

ALTER TABLE timetable MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── SALARIES ──
ALTER TABLE salaries
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_sal_org (organization_id),
    ADD INDEX idx_sal_campus (campus_id),
    ADD INDEX idx_sal_section (section_id);

-- Backfill from users
UPDATE salaries s
    JOIN users u ON u.id = s.user_id
    SET s.organization_id = COALESCE(u.organization_id, 1),
        s.campus_id = u.campus_id,
        s.section_id = u.section_id;

ALTER TABLE salaries MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── EXPENSES (already has section_id) ──
ALTER TABLE expenses
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD INDEX idx_exp_org (organization_id),
    ADD INDEX idx_exp_campus (campus_id);

UPDATE expenses SET organization_id = 1;
ALTER TABLE expenses MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── JOURNAL_ENTRIES (already has section_id) ──
ALTER TABLE journal_entries
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD INDEX idx_je_org (organization_id),
    ADD INDEX idx_je_campus (campus_id);

UPDATE journal_entries SET organization_id = 1;
ALTER TABLE journal_entries MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── BOOKS (Library) ──
ALTER TABLE books
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_books_org (organization_id),
    ADD INDEX idx_books_campus (campus_id),
    ADD INDEX idx_books_section (section_id);

UPDATE books SET organization_id = 1;
ALTER TABLE books MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── BUSES (Transport) ──
ALTER TABLE buses
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_buses_org (organization_id),
    ADD INDEX idx_buses_campus (campus_id),
    ADD INDEX idx_buses_section (section_id);

UPDATE buses SET organization_id = 1;
ALTER TABLE buses MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── USER_ROLE_SECTIONS ──
ALTER TABLE user_role_sections
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER section_id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD INDEX idx_urs_org (organization_id);
UPDATE user_role_sections SET organization_id = 1;
ALTER TABLE user_role_sections MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── HOLIDAYS ──
ALTER TABLE holidays
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD INDEX idx_holidays_org (organization_id),
    ADD INDEX idx_holidays_campus (campus_id);
UPDATE holidays SET organization_id = 1;

-- ── TIMETABLE_TEMPLATES ──
ALTER TABLE timetable_templates
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD INDEX idx_ttpl_org (organization_id),
    ADD INDEX idx_ttpl_campus (campus_id);
UPDATE timetable_templates SET organization_id = 1;

-- ── ACTIVITIES ──
ALTER TABLE activities
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD INDEX idx_act_org (organization_id),
    ADD INDEX idx_act_campus (campus_id);
UPDATE activities SET organization_id = 1;

-- ── ACADEMIC_SESSIONS ──
ALTER TABLE academic_sessions
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD INDEX idx_as_org (organization_id),
    ADD INDEX idx_as_campus (campus_id);
UPDATE academic_sessions SET organization_id = 1;
ALTER TABLE academic_sessions MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── TERMS ──
ALTER TABLE terms
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD INDEX idx_terms_org (organization_id),
    ADD INDEX idx_terms_campus (campus_id);
UPDATE terms t JOIN academic_sessions s ON s.id = t.session_id
    SET t.organization_id = COALESCE(s.organization_id, 1),
        t.campus_id = s.campus_id;
ALTER TABLE terms MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── CLASS_SUBJECTS ──
ALTER TABLE class_subjects
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER subject_id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_cs_org (organization_id),
    ADD INDEX idx_cs_campus (campus_id),
    ADD INDEX idx_cs_section (section_id);
UPDATE class_subjects cs
    JOIN classes c ON c.id = cs.class_id
    SET cs.section_id = c.section_id,
        cs.organization_id = COALESCE(c.organization_id, 1),
        cs.campus_id = c.campus_id;
ALTER TABLE class_subjects MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── PARENTS (pivot to users has org_id) ──
ALTER TABLE parents
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD INDEX idx_par_org (organization_id);
UPDATE parents p JOIN users u ON u.id = p.user_id
    SET p.organization_id = COALESCE(u.organization_id, 1),
        p.campus_id = u.campus_id;
ALTER TABLE parents MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── TEACHERS (pivot to users has org_id) ──
ALTER TABLE teachers
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD INDEX idx_teach_org (organization_id);
UPDATE teachers t JOIN users u ON u.id = t.user_id
    SET t.organization_id = COALESCE(u.organization_id, 1),
        t.campus_id = u.campus_id;
ALTER TABLE teachers MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── ASSIGNMENT_SUBMISSIONS (inherits from assignments) ──
ALTER TABLE assignment_submissions
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_asub_org (organization_id),
    ADD INDEX idx_asub_campus (campus_id),
    ADD INDEX idx_asub_section (section_id);
UPDATE assignment_submissions s
    JOIN assignments a ON a.id = s.assignment_id
    SET s.section_id = a.section_id,
        s.organization_id = COALESCE(a.organization_id, 1),
        s.campus_id = a.campus_id;
ALTER TABLE assignment_submissions MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── EXAM_QUESTIONS (inherits from exams) ──
ALTER TABLE exam_questions
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_eq_org (organization_id),
    ADD INDEX idx_eq_campus (campus_id),
    ADD INDEX idx_eq_section (section_id);
UPDATE exam_questions q
    JOIN exams e ON e.id = q.exam_id
    SET q.section_id = e.section_id,
        q.organization_id = COALESCE(e.organization_id, 1),
        q.campus_id = e.campus_id;
ALTER TABLE exam_questions MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── EXAM_RESULTS (inherits from exams) ──
ALTER TABLE exam_results
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_er_org (organization_id),
    ADD INDEX idx_er_campus (campus_id),
    ADD INDEX idx_er_section (section_id);
UPDATE exam_results r
    JOIN exams e ON e.id = r.exam_id
    SET r.section_id = e.section_id,
        r.organization_id = COALESCE(e.organization_id, 1),
        r.campus_id = e.campus_id;
ALTER TABLE exam_results MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── CERTIFICATES (inherits from students) ──
ALTER TABLE certificates
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_cert_org (organization_id),
    ADD INDEX idx_cert_campus (campus_id),
    ADD INDEX idx_cert_section (section_id);
UPDATE certificates cert
    JOIN students st ON st.id = cert.student_id
    SET cert.section_id = st.section_id,
        cert.organization_id = COALESCE(st.organization_id, 1),
        cert.campus_id = st.campus_id;
ALTER TABLE certificates MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── ONLINE_REGISTRATIONS (already has section_id) ──
ALTER TABLE online_registrations
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD INDEX idx_oreg_org (organization_id),
    ADD INDEX idx_oreg_campus (campus_id);
UPDATE online_registrations SET organization_id = 1;
ALTER TABLE online_registrations MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── REGISTRATION_CHILDREN (already has section_id) ──
ALTER TABLE registration_children
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD INDEX idx_rchild_org (organization_id);
UPDATE registration_children rc
    JOIN online_registrations o ON o.id = rc.registration_id
    SET rc.organization_id = COALESCE(o.organization_id, 1),
        rc.campus_id = o.campus_id;
ALTER TABLE registration_children MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── BOOK_BORROWS (inherits from books) ──
ALTER TABLE book_borrows
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_bb_org (organization_id),
    ADD INDEX idx_bb_campus (campus_id),
    ADD INDEX idx_bb_section (section_id);
UPDATE book_borrows bb
    JOIN books b ON b.id = bb.book_id
    SET bb.section_id = b.section_id,
        bb.organization_id = COALESCE(b.organization_id, 1),
        bb.campus_id = b.campus_id;
ALTER TABLE book_borrows MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── HOSTELS (may have been dropped by migration 027) ──
SET @has_hostels = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hostels');
SET @sql_hostels = IF(@has_hostels > 0,
    'ALTER TABLE hostels
        ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
        ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
        ADD INDEX idx_host_org (organization_id),
        ADD INDEX idx_host_campus (campus_id)',
    'DO 1');
PREPARE stmt_host FROM @sql_hostels;
EXECUTE stmt_host;
DEALLOCATE PREPARE stmt_host;

SET @sql_host_upd = IF(@has_hostels > 0, 'UPDATE hostels SET organization_id = 1', 'DO 1');
PREPARE stmt_host_upd FROM @sql_host_upd;
EXECUTE stmt_host_upd;
DEALLOCATE PREPARE stmt_host_upd;

SET @sql_host_mod = IF(@has_hostels > 0, 'ALTER TABLE hostels MODIFY COLUMN organization_id INT UNSIGNED NOT NULL', 'DO 1');
PREPARE stmt_host_mod FROM @sql_host_mod;
EXECUTE stmt_host_mod;
DEALLOCATE PREPARE stmt_host_mod;

-- ── HOSTEL_ROOMS (may have been dropped) ──
SET @has_hr = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hostel_rooms');
SET @sql_hr = IF(@has_hr > 0,
    'ALTER TABLE hostel_rooms
        ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
        ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
        ADD INDEX idx_hr_org (organization_id),
        ADD INDEX idx_hr_campus (campus_id)',
    'DO 1');
PREPARE stmt_hr FROM @sql_hr;
EXECUTE stmt_hr;
DEALLOCATE PREPARE stmt_hr;

SET @sql_hr_upd = IF(@has_hr > 0,
    'UPDATE hostel_rooms hr JOIN hostels h ON h.id = hr.hostel_id SET hr.organization_id = COALESCE(h.organization_id, 1), hr.campus_id = h.campus_id',
    'DO 1');
PREPARE stmt_hr_upd FROM @sql_hr_upd;
EXECUTE stmt_hr_upd;
DEALLOCATE PREPARE stmt_hr_upd;

SET @sql_hr_mod = IF(@has_hr > 0, 'ALTER TABLE hostel_rooms MODIFY COLUMN organization_id INT UNSIGNED NOT NULL', 'DO 1');
PREPARE stmt_hr_mod FROM @sql_hr_mod;
EXECUTE stmt_hr_mod;
DEALLOCATE PREPARE stmt_hr_mod;

-- ── HOSTEL_ALLOCATIONS (may have been dropped) ──
SET @has_ha = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'hostel_allocations');
SET @sql_ha = IF(@has_ha > 0,
    'ALTER TABLE hostel_allocations
        ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
        ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
        ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
        ADD INDEX idx_ha_org (organization_id),
        ADD INDEX idx_ha_campus (campus_id),
        ADD INDEX idx_ha_section (section_id)',
    'DO 1');
PREPARE stmt_ha FROM @sql_ha;
EXECUTE stmt_ha;
DEALLOCATE PREPARE stmt_ha;

SET @sql_ha_upd = IF(@has_ha > 0,
    'UPDATE hostel_allocations ha JOIN students st ON st.id = ha.student_id SET ha.section_id = st.section_id, ha.organization_id = COALESCE(st.organization_id, 1), ha.campus_id = st.campus_id',
    'DO 1');
PREPARE stmt_ha_upd FROM @sql_ha_upd;
EXECUTE stmt_ha_upd;
DEALLOCATE PREPARE stmt_ha_upd;

SET @sql_ha_mod = IF(@has_ha > 0, 'ALTER TABLE hostel_allocations MODIFY COLUMN organization_id INT UNSIGNED NOT NULL', 'DO 1');
PREPARE stmt_ha_mod FROM @sql_ha_mod;
EXECUTE stmt_ha_mod;
DEALLOCATE PREPARE stmt_ha_mod;

-- ── BUSES ──
ALTER TABLE buses
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_bus_org (organization_id),
    ADD INDEX idx_bus_campus (campus_id),
    ADD INDEX idx_bus_section (section_id);
UPDATE buses SET organization_id = 1;
ALTER TABLE buses MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── BUS_ROUTES (inherits from buses) ──
ALTER TABLE bus_routes
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_br_org (organization_id),
    ADD INDEX idx_br_campus (campus_id),
    ADD INDEX idx_br_section (section_id);
UPDATE bus_routes br
    JOIN buses b ON b.id = br.bus_id
    SET br.section_id = b.section_id,
        br.organization_id = COALESCE(b.organization_id, 1),
        br.campus_id = b.campus_id;
ALTER TABLE bus_routes MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── BUS_ALLOCATIONS (inherits from students) ──
ALTER TABLE bus_allocations
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_ba_org (organization_id),
    ADD INDEX idx_ba_campus (campus_id),
    ADD INDEX idx_ba_section (section_id);
UPDATE bus_allocations ba
    JOIN students st ON st.id = ba.student_id
    SET ba.section_id = st.section_id,
        ba.organization_id = COALESCE(st.organization_id, 1),
        ba.campus_id = st.campus_id;
ALTER TABLE bus_allocations MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── ATTENDANCE_SESSIONS (inherits from classes) ──
ALTER TABLE attendance_sessions
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_att_sess_org (organization_id),
    ADD INDEX idx_att_sess_campus (campus_id),
    ADD INDEX idx_att_sess_section (section_id);
UPDATE attendance_sessions asess
    JOIN classes c ON c.id = asess.class_id
    SET asess.section_id = c.section_id,
        asess.organization_id = COALESCE(c.organization_id, 1),
        asess.campus_id = c.campus_id;
ALTER TABLE attendance_sessions MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── FEE_INSTALLMENT_PLANS (inherits from students) ──
ALTER TABLE fee_installment_plans
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_fip_org (organization_id),
    ADD INDEX idx_fip_campus (campus_id),
    ADD INDEX idx_fip_section (section_id);
UPDATE fee_installment_plans fip
    JOIN students st ON st.id = fip.student_id
    SET fip.section_id = st.section_id,
        fip.organization_id = COALESCE(st.organization_id, 1),
        fip.campus_id = st.campus_id;
ALTER TABLE fee_installment_plans MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── ALUMNI (inherits from students) ──
ALTER TABLE alumni
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD COLUMN campus_id INT UNSIGNED DEFAULT NULL AFTER organization_id,
    ADD COLUMN section_id INT UNSIGNED DEFAULT NULL AFTER campus_id,
    ADD INDEX idx_al_org (organization_id),
    ADD INDEX idx_al_campus (campus_id),
    ADD INDEX idx_al_section (section_id);
UPDATE alumni al
    JOIN students st ON st.id = al.student_id
    SET al.section_id = st.section_id,
        al.organization_id = COALESCE(st.organization_id, 1),
        al.campus_id = st.campus_id;
ALTER TABLE alumni MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── NOTIFICATIONS (inherits from users) ──
ALTER TABLE notifications
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD INDEX idx_notif_org (organization_id);
UPDATE notifications n JOIN users u ON u.id = n.user_id
    SET n.organization_id = COALESCE(u.organization_id, 1);
ALTER TABLE notifications MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;

-- ── MESSAGES (inherits from users - sender) ──
ALTER TABLE messages
    ADD COLUMN organization_id INT UNSIGNED DEFAULT NULL AFTER id,
    ADD INDEX idx_msg_org (organization_id);
UPDATE messages m JOIN users u ON u.id = m.sender_id
    SET m.organization_id = COALESCE(u.organization_id, 1);
ALTER TABLE messages MODIFY COLUMN organization_id INT UNSIGNED NOT NULL;
