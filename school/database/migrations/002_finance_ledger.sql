-- ============================================================
-- General Ledger + Expense Tracking (Finance Rebuild)
-- ============================================================

-- ------------------------------------------------------------
-- Chart of Accounts
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS chart_of_accounts (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code       VARCHAR(10) NOT NULL UNIQUE,
    name       VARCHAR(100) NOT NULL,
    type       ENUM('asset','liability','equity','income','expense') NOT NULL,
    is_system  TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO chart_of_accounts (code, name, type) VALUES
    ('1000', 'Cash in Hand',                 'asset'),
    ('1010', 'Bank Account',                 'asset'),
    ('2000', 'Accounts Payable',             'liability'),
    ('3000', 'Retained Earnings',            'equity'),
    ('4000', 'Tuition Fees',                 'income'),
    ('4010', 'Transport Fees',               'income'),
    ('4020', 'Hostel Fees',                  'income'),
    ('4030', 'Other Fees / Miscellaneous',   'income'),
    ('5000', 'Salaries & Wages',             'expense'),
    ('5010', 'Utilities',                    'expense'),
    ('5020', 'Maintenance & Repairs',        'expense'),
    ('5030', 'Teaching Materials & Supplies','expense'),
    ('5040', 'Transport & Fuel',             'expense'),
    ('5050', 'Marketing & Admissions',       'expense'),
    ('5060', 'Administrative Expenses',      'expense'),
    ('5070', 'Other Expenses',               'expense')
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- ------------------------------------------------------------
-- General Ledger
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS journal_entries (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    entry_date  DATE NOT NULL,
    description VARCHAR(255) NOT NULL,
    source_type ENUM('payment','salary','expense','manual') NOT NULL,
    source_id   INT UNSIGNED DEFAULT NULL,
    section_id  INT UNSIGNED DEFAULT NULL,
    created_by  INT UNSIGNED DEFAULT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (section_id)  REFERENCES sections(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by)  REFERENCES users(id)    ON DELETE SET NULL,
    INDEX idx_source (source_type, source_id),
    INDEX idx_entry_date (entry_date)
);

CREATE TABLE IF NOT EXISTS journal_lines (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    journal_entry_id  INT UNSIGNED NOT NULL,
    account_id        INT UNSIGNED NOT NULL,
    debit             DECIMAL(12,2) NOT NULL DEFAULT 0,
    credit            DECIMAL(12,2) NOT NULL DEFAULT 0,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (journal_entry_id) REFERENCES journal_entries(id) ON DELETE CASCADE,
    FOREIGN KEY (account_id)       REFERENCES chart_of_accounts(id),
    INDEX idx_journal_entry (journal_entry_id),
    INDEX idx_account (account_id)
);

-- ------------------------------------------------------------
-- Expenses (money-out module)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS expenses (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    expense_date   DATE NOT NULL,
    account_id     INT UNSIGNED NOT NULL,
    vendor         VARCHAR(150) DEFAULT NULL,
    description    VARCHAR(255) NOT NULL,
    amount         DECIMAL(12,2) NOT NULL,
    payment_method ENUM('cash','bank','online') NOT NULL DEFAULT 'cash',
    section_id     INT UNSIGNED DEFAULT NULL,
    status         ENUM('pending','approved','rejected','paid') NOT NULL DEFAULT 'pending',
    recorded_by    INT UNSIGNED DEFAULT NULL,
    approved_by    INT UNSIGNED DEFAULT NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (account_id)  REFERENCES chart_of_accounts(id),
    FOREIGN KEY (section_id)  REFERENCES sections(id) ON DELETE SET NULL,
    FOREIGN KEY (recorded_by) REFERENCES users(id)    ON DELETE SET NULL,
    FOREIGN KEY (approved_by) REFERENCES users(id)    ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_expense_date (expense_date)
);
