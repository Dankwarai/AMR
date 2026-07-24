-- QR self-check-in attendance sessions. See AttendanceController::generateQr/scan.
CREATE TABLE IF NOT EXISTS attendance_sessions (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id    INT UNSIGNED NOT NULL,
    date        DATE NOT NULL,
    token       VARCHAR(32) NOT NULL,
    expires_at  DATETIME NOT NULL,
    created_by  INT UNSIGNED NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY idx_token (token),
    INDEX idx_class_date (class_id, date),
    FOREIGN KEY (class_id)   REFERENCES classes(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)   ON DELETE CASCADE
);
