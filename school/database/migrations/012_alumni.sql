-- Alumni archive: see AlumniController.
CREATE TABLE IF NOT EXISTS alumni (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id           INT UNSIGNED NOT NULL,
    final_class_id       INT UNSIGNED DEFAULT NULL,
    graduation_session_id INT UNSIGNED DEFAULT NULL,
    reason               ENUM('graduated','transferred','withdrawn','other') NOT NULL DEFAULT 'graduated',
    notes                TEXT,
    archived_by          INT UNSIGNED DEFAULT NULL,
    archived_at          TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY idx_student (student_id),
    FOREIGN KEY (student_id)   REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (final_class_id) REFERENCES classes(id) ON DELETE SET NULL,
    FOREIGN KEY (graduation_session_id) REFERENCES academic_sessions(id) ON DELETE SET NULL,
    FOREIGN KEY (archived_by)  REFERENCES users(id) ON DELETE SET NULL
);
