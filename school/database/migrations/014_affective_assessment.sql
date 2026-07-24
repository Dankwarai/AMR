CREATE TABLE IF NOT EXISTS affective_traits (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category ENUM('affective','psychomotor') NOT NULL,
    is_active TINYINT(1) DEFAULT 1
);

CREATE TABLE IF NOT EXISTS affective_scores (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    term_id INT UNSIGNED NOT NULL,
    trait_id INT UNSIGNED NOT NULL,
    score ENUM('A','B','C','D','E') NOT NULL DEFAULT 'B',
    remark TEXT DEFAULT NULL,
    recorded_by INT UNSIGNED DEFAULT NULL,
    UNIQUE KEY uq_affective (student_id, term_id, trait_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (term_id) REFERENCES terms(id),
    FOREIGN KEY (trait_id) REFERENCES affective_traits(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
);

INSERT IGNORE INTO affective_traits (name, category) VALUES
('Punctuality', 'affective'),
('Neatness', 'affective'),
('Honesty', 'affective'),
('Leadership', 'affective'),
('Cooperation', 'affective'),
('Politeness', 'affective'),
('Handwriting', 'psychomotor'),
('Sports & Games', 'psychomotor'),
('Art & Craft', 'psychomotor'),
('Verbal Fluency', 'psychomotor');
