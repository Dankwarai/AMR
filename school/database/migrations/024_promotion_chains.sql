CREATE TABLE IF NOT EXISTS promotion_chains (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    section_id INT UNSIGNED NOT NULL,
    class_id   INT UNSIGNED NOT NULL,
    stage_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_section_class (section_id, class_id),
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
    FOREIGN KEY (class_id)   REFERENCES classes(id)   ON DELETE CASCADE
) ENGINE=InnoDB;
