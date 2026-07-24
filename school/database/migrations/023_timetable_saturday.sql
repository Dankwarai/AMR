ALTER TABLE timetable MODIFY COLUMN day ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL;
ALTER TABLE timetable_templates MODIFY COLUMN day ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL;
