-- ============================================================
-- Finance Full Build-Out: Adjustments, Payroll Deductions,
-- Refunds, Liability Accounts
-- ============================================================

-- ------------------------------------------------------------
-- Fee Adjustments (discounts, scholarships, waivers, penalties)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fee_adjustments (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id  INT UNSIGNED NOT NULL,
    fee_id      INT UNSIGNED NOT NULL,
    kind        ENUM('discount','scholarship','waiver','penalty') NOT NULL,
    adjust_type ENUM('percent','fixed') NOT NULL DEFAULT 'fixed',
    value       DECIMAL(12,2) NOT NULL,
    reason      VARCHAR(255) DEFAULT NULL,
    created_by  INT UNSIGNED DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_adjustment (student_id, fee_id, kind),
    FOREIGN KEY (student_id) REFERENCES students(id)       ON DELETE CASCADE,
    FOREIGN KEY (fee_id)     REFERENCES fee_structures(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)          ON DELETE SET NULL
);

-- ------------------------------------------------------------
-- Per-student net fee view — the single point of truth for what
-- each student owes. gross − discounts/scholarships/waivers + penalties.
-- ------------------------------------------------------------
CREATE OR REPLACE VIEW v_student_fees AS
SELECT
    st.id          AS student_id,
    fs.id          AS fee_id,
    fs.term_id     AS term_id,
    fs.class_id    AS class_id,
    st.section_id  AS section_id,
    fs.category    AS category,
    fs.amount      AS gross_amount,
    GREATEST(0, fs.amount
        - COALESCE(SUM(CASE WHEN fa.kind IN ('discount','scholarship','waiver')
            THEN CASE WHEN fa.adjust_type='percent' THEN fs.amount * fa.value / 100 ELSE fa.value END
            ELSE 0 END), 0)
        + COALESCE(SUM(CASE WHEN fa.kind = 'penalty'
            THEN CASE WHEN fa.adjust_type='percent' THEN fs.amount * fa.value / 100 ELSE fa.value END
            ELSE 0 END), 0)
    ) AS net_amount
FROM students st
JOIN fee_structures fs ON fs.class_id = st.class_id
LEFT JOIN fee_adjustments fa ON fa.student_id = st.id AND fa.fee_id = fs.id
GROUP BY st.id, fs.id, fs.term_id, fs.class_id, st.section_id, fs.category, fs.amount;

-- ------------------------------------------------------------
-- Salary Deductions (tax, pension, loans, other)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS salary_deductions (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    salary_id INT UNSIGNED NOT NULL,
    dtype     ENUM('tax','pension','loan','other') NOT NULL DEFAULT 'other',
    label     VARCHAR(100) NOT NULL,
    amount    DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (salary_id) REFERENCES salaries(id) ON DELETE CASCADE,
    INDEX idx_salary (salary_id)
);

-- ------------------------------------------------------------
-- Refund linkage: a refund is a negative payments row pointing
-- at the original payment.
-- ------------------------------------------------------------
ALTER TABLE payments
    ADD COLUMN refund_of INT UNSIGNED DEFAULT NULL,
    ADD CONSTRAINT fk_payments_refund_of FOREIGN KEY (refund_of) REFERENCES payments(id) ON DELETE SET NULL;

-- ------------------------------------------------------------
-- Liability accounts for payroll deductions
-- ------------------------------------------------------------
INSERT INTO chart_of_accounts (code, name, type) VALUES
    ('2010', 'Tax Payable',              'liability'),
    ('2020', 'Pension Payable',          'liability'),
    ('2030', 'Other Deductions Payable', 'liability')
ON DUPLICATE KEY UPDATE name = VALUES(name);
