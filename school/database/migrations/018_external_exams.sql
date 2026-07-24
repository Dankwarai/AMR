CREATE TABLE IF NOT EXISTS external_exam_types (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1
);

CREATE TABLE IF NOT EXISTS external_grading_scales (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    external_type_id INT UNSIGNED NOT NULL,
    grade VARCHAR(5) NOT NULL,
    min_score TINYINT UNSIGNED NOT NULL,
    max_score TINYINT UNSIGNED NOT NULL,
    remark VARCHAR(50) DEFAULT NULL,
    grade_point DECIMAL(3,1) DEFAULT NULL,
    FOREIGN KEY (external_type_id) REFERENCES external_exam_types(id) ON DELETE CASCADE
);

ALTER TABLE exams ADD COLUMN external_type_id INT UNSIGNED DEFAULT NULL AFTER is_active;
ALTER TABLE exams ADD COLUMN external_grade VARCHAR(5) DEFAULT NULL AFTER external_type_id;

INSERT IGNORE INTO external_exam_types (name, description) VALUES
('WAEC', 'West African Examinations Council'),
('NECO', 'National Examinations Council'),
('JAMB', 'Joint Admissions and Matriculation Board');

INSERT IGNORE INTO external_grading_scales (external_type_id, grade, min_score, max_score, remark, grade_point) VALUES
(1, 'A1', 75, 100, 'Excellent', 1.0),
(1, 'B2', 70, 74, 'Very Good', 2.0),
(1, 'B3', 65, 69, 'Good', 3.0),
(1, 'C4', 60, 64, 'Credit', 4.0),
(1, 'C5', 55, 59, 'Credit', 5.0),
(1, 'C6', 50, 54, 'Credit', 6.0),
(1, 'D7', 45, 49, 'Pass', 7.0),
(1, 'E8', 40, 44, 'Pass', 8.0),
(1, 'F9', 0, 39, 'Fail', 9.0);
