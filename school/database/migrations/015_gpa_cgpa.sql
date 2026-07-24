ALTER TABLE grading_scales ADD COLUMN grade_point DECIMAL(3,1) DEFAULT NULL AFTER remark;
UPDATE grading_scales SET grade_point =
  CASE grade
    WHEN 'A' THEN 5.0 WHEN 'B' THEN 4.0 WHEN 'C' THEN 3.0
    WHEN 'D' THEN 2.0 WHEN 'E' THEN 1.0 WHEN 'F' THEN 0.0
  END
WHERE grade_point IS NULL;

CREATE TABLE IF NOT EXISTS cumulative_gpa (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    term_id INT UNSIGNED NOT NULL,
    gpa DECIMAL(4,2) DEFAULT 0.00,
    total_units INT UNSIGNED DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_gpa (student_id, term_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (term_id) REFERENCES terms(id)
);
