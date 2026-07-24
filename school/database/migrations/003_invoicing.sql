-- ============================================================
-- Invoicing & Billing Automation
-- ============================================================

-- ------------------------------------------------------------
-- Fee Reminder Log (throttles the automated cron reminders)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fee_reminder_log (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    term_id    INT UNSIGNED NOT NULL,
    sent_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    sent_by    INT UNSIGNED DEFAULT NULL,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (term_id)    REFERENCES terms(id)    ON DELETE CASCADE,
    FOREIGN KEY (sent_by)    REFERENCES users(id)    ON DELETE SET NULL,
    INDEX idx_student_term (student_id, term_id)
);

-- Default reminder cadence (days between automated reminders); only seeds
-- if not already configured, so it never overwrites an admin's own value.
INSERT IGNORE INTO system_settings (`key`, `value`) VALUES ('fee_reminder_days', '7');
