CREATE TABLE IF NOT EXISTS exam_malpractices (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    exam_id INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NOT NULL,
    incident_type ENUM('tab_switch','copy_paste','unauthorized_device','unauthorized_person','cheating','other') NOT NULL DEFAULT 'other',
    description TEXT DEFAULT NULL,
    evidence JSON DEFAULT NULL,
    reported_by INT UNSIGNED DEFAULT NULL,
    status ENUM('pending','investigating','confirmed','dismissed') DEFAULT 'pending',
    action_taken VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (reported_by) REFERENCES users(id) ON DELETE SET NULL
);
