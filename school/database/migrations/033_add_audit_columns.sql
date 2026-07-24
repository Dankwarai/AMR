-- ============================================================
-- Migration 033: Add created_by / updated_by to all tables
-- Tracks who created/modified every record for full audit trail.
-- Each statement is idempotent via information_schema checks.
-- ============================================================

-- ── CLASSES ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='classes' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE classes ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER created_at, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by, ADD INDEX idx_classes_cb (created_by), ADD INDEX idx_classes_ub (updated_by)','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── SUBJECTS ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='subjects' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE subjects ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER created_at, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by, ADD INDEX idx_subjects_cb (created_by), ADD INDEX idx_subjects_ub (updated_by)','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── STUDENTS ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='students' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE students ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER created_at, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by, ADD INDEX idx_students_cb (created_by), ADD INDEX idx_students_ub (updated_by)','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── TEACHERS ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='teachers' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE teachers ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER created_at, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by, ADD INDEX idx_teachers_cb (created_by), ADD INDEX idx_teachers_ub (updated_by)','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── PARENTS ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='parents' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE parents ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER created_at, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── RESULTS ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='results' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE results ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER created_at, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by, ADD INDEX idx_results_cb (created_by), ADD INDEX idx_results_ub (updated_by)','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── ATTENDANCE ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='attendance' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE attendance ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER created_at, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by, ADD INDEX idx_att_cb (created_by), ADD INDEX idx_att_ub (updated_by)','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── TIMETABLE ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='timetable' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE timetable ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER end_time, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── ASSIGNMENTS ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='assignments' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE assignments ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER created_at, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── ASSIGNMENT_SUBMISSIONS ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='assignment_submissions' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE assignment_submissions ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER submitted_at, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── FEE_STRUCTURES ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='fee_structures' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE fee_structures ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER amount, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by, ADD INDEX idx_fee_cb (created_by)','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── PAYMENTS ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='payments' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE payments ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER created_at, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by, ADD INDEX idx_pay_cb (created_by)','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── EXAMS ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='exams' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE exams ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER created_at, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by, ADD INDEX idx_exams_cb (created_by)','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── EXAM_QUESTIONS ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='exam_questions' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE exam_questions ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER answer, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── EXAM_RESULTS ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='exam_results' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE exam_results ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER submitted_at, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── CERTIFICATES ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='certificates' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE certificates ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER issued_at, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── BOOK_BORROWS ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='book_borrows' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE book_borrows ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER fine, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── HOSTEL_ALLOCATIONS (may have been dropped by migration 027) ──
SET @has_t = (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hostel_allocations');
SET @has_c = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hostel_allocations' AND COLUMN_NAME='created_by');
SET @sql = IF(@has_t>0 AND @has_c=0,'ALTER TABLE hostel_allocations ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER created_at, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── BUS_ALLOCATIONS ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='bus_allocations' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE bus_allocations ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER created_at, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── SALARIES ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='salaries' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE salaries ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER created_at, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── EXPENSES ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='expenses' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE expenses ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER created_at, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── JOURNAL_ENTRIES ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='journal_entries' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE journal_entries ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER created_at, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;

-- ── ALUMNI ──
SET @has = (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='alumni' AND COLUMN_NAME='created_by');
SET @sql = IF(@has=0,'ALTER TABLE alumni ADD COLUMN created_by INT UNSIGNED DEFAULT NULL AFTER archived_at, ADD COLUMN updated_by INT UNSIGNED DEFAULT NULL AFTER created_by','DO 1');
PREPARE st FROM @sql; EXECUTE st; DEALLOCATE PREPARE st;
