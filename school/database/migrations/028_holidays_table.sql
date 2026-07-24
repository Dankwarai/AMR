CREATE TABLE IF NOT EXISTS holidays (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    section_id  INT UNSIGNED DEFAULT NULL,
    name        VARCHAR(100) NOT NULL,
    date        DATE NOT NULL,
    is_recurring TINYINT(1) DEFAULT 0,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
    UNIQUE KEY (date, name)
);
