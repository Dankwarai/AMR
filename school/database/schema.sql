-- ============================================================
-- School Management System — Core Schema
-- ============================================================
CREATE DATABASE  school_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE school_db;

-- ------------------------------------------------------------
-- System Settings (drives all dashboards)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS system_settings (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `key`      VARCHAR(100) NOT NULL UNIQUE,
    `value`    TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ------------------------------------------------------------
-- Organizations (multi-tenant root)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS organizations (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(150) NOT NULL,
    slug       VARCHAR(50) NOT NULL UNIQUE,
    logo       VARCHAR(255) DEFAULT NULL,
    address    TEXT,
    phone      VARCHAR(30) DEFAULT NULL,
    email      VARCHAR(150) DEFAULT NULL,
    website    VARCHAR(255) DEFAULT NULL,
    settings   JSON DEFAULT NULL,
    is_active  TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Campuses (physical locations within an organization)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS campuses (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id INT UNSIGNED NOT NULL,
    name            VARCHAR(150) NOT NULL,
    address         TEXT,
    phone           VARCHAR(30) DEFAULT NULL,
    is_active       TINYINT(1) DEFAULT 1,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (organization_id) REFERENCES organizations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Sections (Primary / Secondary / Nursery / etc.)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sections (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id INT UNSIGNED NOT NULL,
    campus_id       INT UNSIGNED DEFAULT NULL,
    name            VARCHAR(100) NOT NULL,
    head_id         INT UNSIGNED DEFAULT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sections_org (organization_id),
    INDEX idx_sections_campus (campus_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
-- Academic Sessions & Terms
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS academic_sessions (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(50) NOT NULL,   -- e.g. 2025/2026
    is_active  TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS terms (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    session_id INT UNSIGNED NOT NULL,
    name       VARCHAR(20) NOT NULL,   -- 1st, 2nd, 3rd
    is_active  TINYINT(1) DEFAULT 0,
    start_date DATE,
    end_date   DATE,
    FOREIGN KEY (session_id) REFERENCES academic_sessions(id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- Roles & Permissions
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS roles (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name          VARCHAR(50) NOT NULL UNIQUE,   -- system key: e.g. super_admin
    display_name  VARCHAR(100) NOT NULL,        -- label for UI
    is_active     TINYINT(1) DEFAULT 1,
    is_public     TINYINT(1) DEFAULT 0,         -- show on registration form?
    vacancy_open  TINYINT(1) DEFAULT 0,         -- is it open for applications?
    required_fields JSON DEFAULT NULL           -- custom fields config
);

CREATE TABLE IF NOT EXISTS user_roles (
    user_id INT UNSIGNED NOT NULL,
    role_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, role_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS permissions (
    id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS role_permissions (
    role_id       INT UNSIGNED NOT NULL,
    permission_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (role_id, permission_id),
    FOREIGN KEY (role_id)       REFERENCES roles(id)       ON DELETE CASCADE,
    FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- Users
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    organization_id INT UNSIGNED NOT NULL,
    campus_id       INT UNSIGNED DEFAULT NULL,
    role_id       INT UNSIGNED DEFAULT NULL,  -- Legacy fallback
    section_id    INT UNSIGNED DEFAULT NULL,
    INDEX idx_users_org (organization_id),
    INDEX idx_users_campus (campus_id),
    username      VARCHAR(50) DEFAULT NULL UNIQUE,
    first_name    VARCHAR(100) NOT NULL,
    last_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    phone         VARCHAR(20),
    password_hash VARCHAR(255) NOT NULL,
    avatar        VARCHAR(255) DEFAULT NULL,
    bio           TEXT,
    date_of_birth DATE DEFAULT NULL,
    gender        ENUM('male','female','other') DEFAULT NULL,
    country       VARCHAR(100) DEFAULT NULL,
    city          VARCHAR(100) DEFAULT NULL,
    is_active     TINYINT(1) DEFAULT 1,
    last_login    DATETIME DEFAULT NULL,
    bank_name     VARCHAR(100) DEFAULT NULL,
    account_number VARCHAR(10) DEFAULT NULL,
    account_name  VARCHAR(150) DEFAULT NULL,
    totp_secret          VARCHAR(64) DEFAULT NULL,
    totp_enabled         TINYINT(1) DEFAULT 0,
    totp_recovery_codes  TEXT DEFAULT NULL,
    email_verified_at    DATETIME DEFAULT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id)    REFERENCES roles(id),
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE SET NULL
);

-- ------------------------------------------------------------
-- Classes & Subjects
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS classes (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    section_id INT UNSIGNED NOT NULL,
    name       VARCHAR(50) NOT NULL,   -- e.g. JSS 1, Primary 3
    arm        VARCHAR(10) DEFAULT 'A',
    class_master_id INT UNSIGNED DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (section_id)      REFERENCES sections(id) ON DELETE CASCADE,
    FOREIGN KEY (class_master_id) REFERENCES users(id)    ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS subjects (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    section_id INT UNSIGNED NOT NULL,
    name       VARCHAR(100) NOT NULL,
    code       VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (section_id)      REFERENCES sections(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS class_subjects (
    class_id   INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    teacher_id INT UNSIGNED DEFAULT NULL,
    PRIMARY KEY (class_id, subject_id),
    FOREIGN KEY (class_id)   REFERENCES classes(id)  ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES users(id)    ON DELETE SET NULL
);

-- ------------------------------------------------------------
-- Students
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS students (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL UNIQUE,
    class_id     INT UNSIGNED DEFAULT NULL,
    section_id   INT UNSIGNED NOT NULL,
    student_id       VARCHAR(30) NOT NULL UNIQUE,
    school_email     VARCHAR(150),
    initial_password VARCHAR(255),
    date_of_birth    DATE,
    gender           ENUM('male','female','other'),
    address      TEXT,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    FOREIGN KEY (class_id)   REFERENCES classes(id),
    FOREIGN KEY (section_id) REFERENCES sections(id)
);

-- ------------------------------------------------------------
-- Parents / Guardians
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS parents (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL UNIQUE,
    occupation VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS student_parents (
    student_id INT UNSIGNED NOT NULL,
    parent_id  INT UNSIGNED NOT NULL,
    relation   VARCHAR(50),
    PRIMARY KEY (student_id, parent_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id)  REFERENCES parents(id)  ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- Teachers
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS teachers (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id      INT UNSIGNED NOT NULL UNIQUE,
    employee_id  VARCHAR(30) NOT NULL UNIQUE,
    department   VARCHAR(100),
    qualification VARCHAR(100),
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
-- ------------------------------------------------------------
-- grading_scales
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS grading_scales (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `section_id` int unsigned NOT NULL,
    `grade` varchar(5) NOT NULL,
    `min_score` tinyint unsigned NOT NULL,
    `max_score` tinyint unsigned NOT NULL,
    `remark` varchar(50),
    `grade_point` decimal(3,1),
    FOREIGN KEY (`section_id`) REFERENCES `sections`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- results
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS results (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `student_id` int unsigned NOT NULL,
    `subject_id` int unsigned NOT NULL,
    `class_id` int unsigned NOT NULL,
    `term_id` int unsigned NOT NULL,
    `ca1` tinyint unsigned DEFAULT 0,
    `ca2` tinyint unsigned DEFAULT 0,
    `assignment` tinyint unsigned DEFAULT 0,
    `midterm` tinyint unsigned DEFAULT 0,
    `exam` tinyint unsigned DEFAULT 0,
    `total` tinyint unsigned,
    `grade` varchar(5),
    `remark` varchar(50),
    `position` smallint unsigned,
    `is_approved` tinyint(1) DEFAULT 0,
    `status` enum('draft','pending_approval','approved','rejected') NOT NULL DEFAULT 'draft',
    `pushed_at` datetime,
    `approved_by` int unsigned,
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`),
    FOREIGN KEY (`term_id`) REFERENCES `terms`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- attendance
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS attendance (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `user_id` int unsigned NOT NULL,
    `class_id` int unsigned,
    `date` date NOT NULL,
    `status` enum('present','absent','late','excused') NOT NULL,
    `marked_by` int unsigned,
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`marked_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- timetable
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS timetable (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `class_id` int unsigned NOT NULL,
    `subject_id` int unsigned NOT NULL,
    `teacher_id` int unsigned NOT NULL,
    `day` enum('Monday','Tuesday','Wednesday','Thursday','Friday') NOT NULL,
    `start_time` time NOT NULL,
    `end_time` time NOT NULL,
    FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- timetable_templates
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS timetable_templates (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `section_id` int unsigned DEFAULT NULL,
    `class_id` int unsigned,
    `day` enum('Monday','Tuesday','Wednesday','Thursday','Friday') NOT NULL,
    `slot_type` enum('period','break') NOT NULL DEFAULT 'period',
    `label` varchar(100),
    `subject_id` int unsigned,
    `teacher_id` int unsigned,
    `start_time` time NOT NULL,
    `end_time` time NOT NULL,
    `sort_order` smallint unsigned DEFAULT 0,
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`section_id`) REFERENCES `sections`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- activities
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS activities (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `section_id` int unsigned DEFAULT NULL,
    `name` varchar(100) NOT NULL,
    `day` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'),
    `start_time` time,
    `end_time` time,
    `is_recurring` tinyint(1) DEFAULT 1,
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`section_id`) REFERENCES `sections`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- assignments
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS assignments (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `teacher_id` int unsigned NOT NULL,
    `class_id` int unsigned NOT NULL,
    `subject_id` int unsigned NOT NULL,
    `term_id` int unsigned NOT NULL,
    `title` varchar(200) NOT NULL,
    `description` text,
    `file_path` varchar(255),
    `due_date` date,
    `max_score` tinyint unsigned DEFAULT 10,
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`term_id`) REFERENCES `terms`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- assignment_submissions
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS assignment_submissions (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `assignment_id` int unsigned NOT NULL,
    `student_id` int unsigned NOT NULL,
    `file_path` varchar(255),
    `score` tinyint unsigned,
    `submitted_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`assignment_id`) REFERENCES `assignments`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- fee_structures
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fee_structures (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `class_id` int unsigned NOT NULL,
    `term_id` int unsigned NOT NULL,
    `category` varchar(100) NOT NULL,
    `amount` decimal(10,2) NOT NULL,
    FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`term_id`) REFERENCES `terms`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- payments
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS payments (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `student_id` int unsigned NOT NULL,
    `fee_id` int unsigned NOT NULL,
    `amount_paid` decimal(10,2) NOT NULL,
    `payment_date` date NOT NULL,
    `receipt_no` varchar(50),
    `payment_method` enum('cash','online') NOT NULL DEFAULT 'cash',
    `gateway_ref` varchar(100),
    `recorded_by` int unsigned,
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    `refund_of` int unsigned,
    FOREIGN KEY (`refund_of`) REFERENCES `payments`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`fee_id`) REFERENCES `fee_structures`(`id`),
    FOREIGN KEY (`recorded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- exams
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS exams (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `subject_id` int unsigned NOT NULL,
    `class_id` int unsigned NOT NULL,
    `term_id` int unsigned NOT NULL,
    `title` varchar(200) NOT NULL,
    `exam_type` enum('cbt','pen_paper') NOT NULL DEFAULT 'cbt',
    `status` enum('draft','submitted','approved','graded') DEFAULT 'draft',
    `question_paper_path` varchar(255),
    `submitted_by` int unsigned,
    `submitted_at` datetime,
    `duration` smallint unsigned NOT NULL,
    `max_score` tinyint unsigned DEFAULT 100,
    `start_at` datetime,
    `is_active` tinyint(1) DEFAULT 0,
    `external_type_id` int unsigned,
    `external_grade` varchar(5),
    `has_schedule` tinyint(1) DEFAULT 0,
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`term_id`) REFERENCES `terms`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- exam_questions
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS exam_questions (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `exam_id` int unsigned NOT NULL,
    `question` text NOT NULL,
    `option_a` varchar(255) NOT NULL,
    `option_b` varchar(255) NOT NULL,
    `option_c` varchar(255) NOT NULL,
    `option_d` varchar(255) NOT NULL,
    `answer` enum('a','b','c','d') NOT NULL,
    FOREIGN KEY (`exam_id`) REFERENCES `exams`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- exam_results
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS exam_results (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `exam_id` int unsigned NOT NULL,
    `student_id` int unsigned NOT NULL,
    `score` tinyint unsigned DEFAULT 0,
    `external_grade` varchar(5),
    `teacher_comment` text,
    `submitted_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`exam_id`) REFERENCES `exams`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- notifications
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notifications (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `user_id` int unsigned NOT NULL,
    `title` varchar(200) NOT NULL,
    `body` text,
    `is_read` tinyint(1) DEFAULT 0,
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- messages
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS messages (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `sender_id` int unsigned NOT NULL,
    `receiver_id` int unsigned NOT NULL,
    `body` text NOT NULL,
    `is_read` tinyint(1) DEFAULT 0,
    `sent_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`receiver_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- audit_logs
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_logs (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `user_id` int unsigned,
    `action` varchar(200) NOT NULL,
    `module` varchar(100),
    `payload` json,
    `ip_address` varchar(45),
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- certificates
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS certificates (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `student_id` int unsigned NOT NULL,
    `type` varchar(50) NOT NULL DEFAULT 'Graduation',
    `session_id` int unsigned NOT NULL,
    `issued_by` int unsigned NOT NULL,
    `issued_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`session_id`) REFERENCES `academic_sessions`(`id`),
    FOREIGN KEY (`issued_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- online_registrations
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS online_registrations (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `full_name` varchar(150) NOT NULL,
    `parent_name` varchar(150),
    `email` varchar(150) NOT NULL,
    `phone` varchar(30),
    `parent_phone` varchar(30),
    `date_of_birth` date,
    `gender` enum('male','female','other'),
    `avatar` varchar(255),
    `completeness_score` tinyint unsigned DEFAULT 0,
    `section` varchar(50),
    `message` text,
    `status` enum('new','contacted','admitted') NOT NULL DEFAULT 'new',
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- registration_children
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS registration_children (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `registration_id` int unsigned NOT NULL,
    `section_id` int unsigned DEFAULT NULL,
    `full_name` varchar(150) NOT NULL,
    `gender` varchar(10),
    `date_of_birth` date,
    `section` varchar(50),
    `avatar` varchar(255),
    `completeness_score` int unsigned DEFAULT 0,
    `status` enum('new','contacted','admitted') NOT NULL DEFAULT 'new',
    `school_email` varchar(150),
    `initial_password` varchar(255),
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`registration_id`) REFERENCES `online_registrations`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`section_id`) REFERENCES `sections`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- books
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS books (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `title` varchar(200) NOT NULL,
    `author` varchar(150),
    `isbn` varchar(30),
    `category` varchar(100),
    `quantity` int unsigned DEFAULT 1,
    `available` int unsigned DEFAULT 1,
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- book_borrows
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS book_borrows (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `book_id` int unsigned NOT NULL,
    `user_id` int unsigned NOT NULL,
    `borrowed_at` date NOT NULL,
    `due_date` date NOT NULL,
    `returned_at` date,
    `fine` decimal(8,2) DEFAULT 0.00,
    FOREIGN KEY (`book_id`) REFERENCES `books`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- hostels
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS hostels (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  type ENUM('boys','girls') NOT NULL,
  capacity INT UNSIGNED DEFAULT 40,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- hostel_rooms
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS hostel_rooms (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  hostel_id INT UNSIGNED NOT NULL,
  room_no VARCHAR(10) NOT NULL,
  capacity INT UNSIGNED DEFAULT 4,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (hostel_id) REFERENCES hostels(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- hostel_allocations
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS hostel_allocations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  room_id INT UNSIGNED NOT NULL,
  student_id INT UNSIGNED NOT NULL,
  status ENUM('active','moved_out') DEFAULT 'active',
  moved_out_at DATE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (room_id) REFERENCES hostel_rooms(id) ON DELETE CASCADE,
  FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- buses
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS buses (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `plate_no` varchar(20) NOT NULL,
    `capacity` int unsigned DEFAULT 30,
    `driver_name` varchar(100),
    `driver_phone` varchar(20),
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- bus_routes
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bus_routes (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `bus_id` int unsigned NOT NULL,
    `route_name` varchar(100) NOT NULL,
    `stops` text,
    FOREIGN KEY (`bus_id`) REFERENCES `buses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- bus_allocations
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bus_allocations (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `route_id` int unsigned NOT NULL,
    `student_id` int unsigned NOT NULL,
    `term_id` int unsigned NOT NULL,
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`route_id`) REFERENCES `bus_routes`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`term_id`) REFERENCES `terms`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- expenses
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS expenses (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `expense_date` date NOT NULL,
    `account_id` int unsigned NOT NULL,
    `vendor` varchar(150),
    `description` varchar(255) NOT NULL,
    `amount` decimal(12,2) NOT NULL,
    `payment_method` enum('cash','bank','online') NOT NULL DEFAULT 'cash',
    `status` enum('pending','approved','rejected','paid') NOT NULL DEFAULT 'pending',
    `section_id` int unsigned DEFAULT NULL,
    `recorded_by` int unsigned,
    `approved_by` int unsigned,
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`account_id`) REFERENCES `chart_of_accounts`(`id`),
    FOREIGN KEY (`section_id`) REFERENCES `sections`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`recorded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`approved_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- journal_entries
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS journal_entries (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `entry_date` date NOT NULL,
    `description` varchar(255) NOT NULL,
    `source_type` enum('payment','salary','expense','manual') NOT NULL,
    `source_id` int unsigned,
    `section_id` int unsigned DEFAULT NULL,
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`section_id`) REFERENCES `sections`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- holidays
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS holidays (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `name` varchar(100) NOT NULL,
    `date` date NOT NULL,
    `is_recurring` tinyint(1) DEFAULT 0,
    `section_id` int unsigned DEFAULT NULL,
    `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`section_id`) REFERENCES `sections`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- user_role_sections
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS user_role_sections (
    `user_id` int unsigned NOT NULL,
    `role_id` int unsigned NOT NULL,
    `section_id` int unsigned NOT NULL,
    PRIMARY KEY (`user_id`, `role_id`, `section_id`),
    FOREIGN KEY (`user_id`) REFERENCES `user_roles`(`user_id`) ON DELETE CASCADE,
    FOREIGN KEY (`role_id`) REFERENCES `user_roles`(`role_id`) ON DELETE CASCADE,
    FOREIGN KEY (`section_id`) REFERENCES `sections`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Performance Indexes
-- ------------------------------------------------------------
CREATE INDEX idx_results_student ON results(student_id);
CREATE INDEX idx_results_class_term ON results(class_id, term_id);
CREATE INDEX idx_attendance_date ON attendance(date);
CREATE INDEX idx_payments_student ON payments(student_id);
CREATE INDEX idx_payments_date ON payments(created_at);
CREATE INDEX idx_exams_term ON exams(term_id);
CREATE INDEX idx_notifications_user ON notifications(user_id);
CREATE INDEX idx_messages_sender ON messages(sender_id);
CREATE INDEX idx_messages_receiver ON messages(receiver_id);
CREATE INDEX idx_submissions_assignment ON assignment_submissions(assignment_id);
CREATE INDEX idx_borrows_book ON book_borrows(book_id);
CREATE INDEX idx_borrows_student ON book_borrows(student_id);
CREATE INDEX idx_book_availability ON books(available) WHERE available > 0;
CREATE INDEX idx_activities_type ON activities(is_recurring);
CREATE INDEX idx_templates_class ON timetable_templates(class_id);
CREATE INDEX idx_online_reg_date ON online_registrations(created_at);
CREATE INDEX idx_hostel_alloc_status ON hostel_allocations(status);

INSERT IGNORE INTO roles (name, display_name) VALUES
('super_admin',    'Super Admin'),
('proprietor',     'Proprietor'),
('principal',      'Principal'),
('head_master',    'Head Master'),
('vice_principal', 'Vice Principal'),
('teacher',        'Teacher'),
('accountant',     'Accountant'),
('parent',         'Parent'),
('student',        'Student'),
('exams_officer',  'Exams Officer');

INSERT IGNORE INTO sections (name) VALUES ('Primary'), ('Secondary');

INSERT IGNORE INTO system_settings (`key`, `value`) VALUES
('school_name',    'School Management System'),
('school_logo',    ''),
('school_motto',   ''),
('school_address', ''),
('school_phone',   ''),
('school_email',   ''),
('school_website', ''),
('color_primary',  '#546B41'),
('color_white',    '#FFFFFF'),
('color_red',      '#DC2626'),
('color_maroon',   '#800000'),
('timezone',       'Africa/Lagos'),
('currency',       'NGN'),
('date_format',    'd/m/Y'),
('pass_mark',      '40'),
('ca_total',       '40'),
('exam_total',     '60'),
('sport_day',      'Wednesday'),
('language',                'en'),
('grading_type',            'percentage'),
('current_session_id',      '1'),
('current_term_id',         '1'),
('auto_promote',            '0'),
('result_approval_required','1'),
('attendance_method',       'manual'),
('attendance_window_start', '07:00'),
('attendance_window_end',   '09:00'),
('absence_notify_parent',   '1'),
('school_start_time',       '08:00'),
('school_end_time',         '15:00'),
('period_duration',         '40'),
('break_start',             '10:20'),
('break_end',               '10:40'),
('working_days',            'Monday,Tuesday,Wednesday,Thursday,Friday'),
('fee_late_penalty_pct',    '5'),
('fee_due_day',             '15'),
('smtp_host',               ''),
('smtp_port',               '587'),
('smtp_user',               ''),
('smtp_pass',               ''),
('smtp_from_name',          ''),
('smtp_encryption',         'tls'),
('sms_gateway',             ''),
('sms_api_key',             ''),
('sms_sender_id',           ''),
('paystack_public_key',     ''),
('paystack_secret_key',     '');

INSERT IGNORE INTO academic_sessions (name, is_active) VALUES ('2025/2026', 1);
INSERT IGNORE INTO terms (session_id, name, is_active, start_date, end_date)
VALUES (1, '1st Term', 1, '2025-09-01', '2025-12-15');

INSERT IGNORE INTO activities (section_id, name, day, start_time, end_time, is_recurring)
VALUES (NULL, 'Sport Day', 'Wednesday', '10:00:00', '12:00:00', 1);

INSERT IGNORE INTO users (role_id, first_name, last_name, email, password_hash, is_active)
VALUES (1, 'Super', 'Admin', 'admin@school.com',
        '$2y$12$2pbKxKk2A4kZbNuWpAr8T.LOhaSM9NsY5T9Hwzcbee6gtgqrByvWq', 1);

INSERT IGNORE INTO user_roles (user_id, role_id)
SELECT id, role_id FROM users WHERE role_id IS NOT NULL;

-- Permissions and Role Permissions omitted for brevity but should be included in a full dump.

-- ------------------------------------------------------------
-- Salaries & Payroll (May 2026 Addition)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS salaries (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    amount        DECIMAL(15,2) NOT NULL,
    month         VARCHAR(20) NOT NULL, -- e.g. June 2026
    status        ENUM('pending', 'paid') DEFAULT 'pending',
    payment_date  DATE DEFAULT NULL,
    recorded_by   INT UNSIGNED,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
);

-- ------------------------------------------------------------
-- QR Attendance (July 2026 Addition)
-- Short-lived scan sessions: a teacher generates one per class/date;
-- students scan it with their phone camera to self-check-in.
-- ------------------------------------------------------------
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
-- ------------------------------------------------------------
-- Installment Plans (June 2026 Addition)
-- Tracks agreed partial-payment schedules for students who
-- cannot pay school fees in one lump sum.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fee_installment_plans (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id   INT UNSIGNED NOT NULL,
    fee_id       INT UNSIGNED NOT NULL,
    installments TINYINT UNSIGNED NOT NULL DEFAULT 2,
    notes        TEXT,
    created_by   INT UNSIGNED DEFAULT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_plan (student_id, fee_id),
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (fee_id)     REFERENCES fee_structures(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Birthday wish tracking on students (June 2026 Addition)
-- Prevents duplicate birthday emails in the same calendar year.
ALTER TABLE students ADD COLUMN  last_birthday_wish_year SMALLINT DEFAULT NULL;

-- ------------------------------------------------------------
-- Login Rate Limiting (June 2026 Addition)
-- Tracks failed login attempts for brute-force protection.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_attempts (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip_address  VARCHAR(45) NOT NULL,
    identifier  VARCHAR(255) NOT NULL,
    attempted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ip_identifier (ip_address, identifier),
    INDEX idx_attempted_at (attempted_at)
);

-- ------------------------------------------------------------
-- Password Resets (July 2026 Addition)
-- Stores hashed reset tokens for the forgot-password flow.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS password_resets (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email       VARCHAR(255) NOT NULL,
    token       VARCHAR(64) NOT NULL,
    expires_at  DATETIME NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_token (token)
);

-- ------------------------------------------------------------
-- Remember Me Tokens (July 2026 Addition)
-- Selector/validator pairs backing the "Keep me signed in" login checkbox.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS remember_tokens (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL,
    selector       VARCHAR(24) NOT NULL,
    validator_hash VARCHAR(64) NOT NULL,
    expires_at     DATETIME NOT NULL,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY idx_selector (selector),
    INDEX idx_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- Alumni Archive (July 2026 Addition)
-- Records WHY/WHEN a student left, snapshotting their final class/session,
-- distinct from just flipping users.is_active off with no explanation.
-- ------------------------------------------------------------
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

-- ------------------------------------------------------------
-- Notification Templates (July 2026 Addition)
-- Lets admins customize notification wording without a redeploy.
-- {{placeholder}} tokens are substituted by helpers\Notifier::send().
-- Falls back to a hardcoded default if a key is missing/inactive.
-- ------------------------------------------------------------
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

-- ------------------------------------------------------------
-- Email Verification (July 2026 Addition)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS email_verifications (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    token_hash  VARCHAR(64) NOT NULL,
    expires_at  DATETIME NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user (user_id),
    INDEX idx_token_hash (token_hash),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ------------------------------------------------------------
-- API Tokens (July 2026 Addition)
-- Personal access tokens for the token-authenticated REST API
-- (mobile app integration). Only a hash of the token is stored.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS api_tokens (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    name          VARCHAR(100) DEFAULT NULL,
    token_hash    VARCHAR(64) NOT NULL,
    last_used_at  DATETIME DEFAULT NULL,
    expires_at    DATETIME DEFAULT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY idx_token_hash (token_hash),
    INDEX idx_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
