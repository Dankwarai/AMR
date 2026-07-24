-- Configurable notification wording. See helpers\Notifier::send().
CREATE TABLE IF NOT EXISTS notification_templates (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `key`          VARCHAR(100) NOT NULL UNIQUE,
    label          VARCHAR(150) NOT NULL,
    title_template VARCHAR(255) NOT NULL,
    body_template  TEXT NOT NULL,
    is_active      TINYINT(1) DEFAULT 1,
    updated_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

INSERT INTO notification_templates (`key`, label, title_template, body_template) VALUES
('new_message', 'New Internal Message', 'New message from {{sender_name}}', '{{body_preview}}'),
('application_status_contacted', 'Application Status: Contacted', 'Application Update', '📞 Your application has been reviewed and we will be in touch soon.'),
('application_status_new', 'Application Status: New', 'Application Update', 'Your application status has been updated.'),
('new_application_admin', 'New Public Application (Admin Alert)', '📋 New Application', '{{applicant_name}} applied for {{role_name}}{{child_detail}} (Score: {{score}}%).'),
('exam_submitted_for_review', 'Exam Submitted for Review', '📋 Exam Submission: {{subject_name}} ({{class_name}})', 'Class Master {{class_master_name}} has submitted a CBT exam for review: "{{subject_name}}" — {{class_name}}.{{note_suffix}}')
ON DUPLICATE KEY UPDATE `key`=`key`;
