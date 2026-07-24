# Product Requirements Document (PRD)
## Integrated School Management System (PHP PDO)

---

# 1. Project Overview

## Project Name
Integrated School Management System

## School Sections
- **Primary Section**
- **Secondary Section**

Both sections share the same platform but operate independently with section-specific data, classes, timetables, and activities.

## Section Activities
- **Sport Day:** Every Wednesday (applies to both Primary and Secondary sections)

## Technology Stack
- Backend: PHP 8+ (PDO + OOP)
- Frontend: HTML5, Tailwind CSS / Bootstrap 5
- Database: MySQL
- JavaScript: Vanilla JS + AJAX
- Charts: Chart.js
- Notifications: SweetAlert
- Architecture: MVC Pattern

---

# 2. Project Description

The Integrated School Management System is a centralized and enterprise-level web application designed to automate and manage all school operations in a single platform.

The system supports multiple user roles including Super Admin, Principal, Vice Principal, Teachers, Accountants, Parents, and Students.

All modules are interconnected, meaning changes made by authorized administrators automatically reflect throughout the entire system.

The platform will manage:
- Academics
- Results
- Timetables
- Attendance
- Finance
- Assignments
- Communication
- CBT Exams
- Analytics
- Reports
- Notifications

---

# 3. Objectives

## Primary Objectives
- Digitize school operations
- Improve academic management
- Centralize school data
- Automate result processing
- Improve communication between school, parents, and students
- Reduce manual paperwork
- Improve security and scalability

## Secondary Objectives
- Generate real-time reports
- Improve data accuracy
- Enable online learning support
- Support mobile responsiveness

---

# 4. User Roles and Permissions

## 4.1 Super Admin

### Permissions
- Full access to all modules
- Manage users and permissions
- Manage schools/campuses
- Manage sessions and terms
- Configure system settings
- Monitor activities
- Backup and restore database
- Enable/disable modules
- View analytics dashboard

---

## 4.2 Principal (Admin)

### Permissions
- Manage students
- Manage teachers
- Approve results
- Manage classes and subjects
- View reports
- Publish announcements
- Manage timetable
- Monitor academics

---

## 4.3 Vice Principal

### Permissions
- Supervise academic activities
- Review attendance
- Monitor teacher performance
- Verify assignments
- View timetable

---

## 4.4 Teachers

### Permissions
- Manage assigned subjects
- Upload scores
- Mark attendance
- Upload assignments
- Grade submissions
- View timetable
- Communicate with students and parents

---

## 4.5 Accountant

### Permissions
- Manage fees
- Generate invoices
- Record payments
- Print receipts
- Track expenses
- Generate financial reports

---

## 4.6 Parents

### Permissions
- View child results
- View attendance
- Track assignments
- Monitor fee payments
- Receive notifications
- Chat with teachers

---

## 4.7 Students

### Permissions
- View results
- View timetable
- Submit assignments
- Access study materials
- View attendance
- Participate in CBT exams
- Receive notifications

---

# 5. Functional Requirements

# 5.1 Authentication Module

## Features
- Secure login system
- Password hashing
- Remember me functionality
- Session management
- Role-based access control
- Password reset
- Email verification
- Login activity logs
- Two-factor authentication (optional)

---

# 5.2 Dashboard Module

## Features
- Responsive dashboard
- Analytics cards
- Notifications panel
- Recent activities
- Charts and reports
- Quick action buttons
- **Dynamic content based on system configuration**
- **Real-time updates when admins change settings**

---

# 5.3 System Configuration Module

## Features
- **School Information Settings**
  - School name, logo, motto, address
  - Contact details (email, phone, website)
  - School colors and branding
  - **Primary Green:** `#546B41`
  - **White:** `#FFFFFF`
  - **Red:** `#DC2626`
  - **Maroon:** `#800000`
  
- **Academic Settings**
  - Session management (create, activate, archive)
  - Term management (1st, 2nd, 3rd term)
  - Grading system configuration (A-F, percentage ranges)
  - Pass mark configuration
  - Promotion criteria
  - Result template customization
  
- **Section Management**
  - Add/edit/delete sections (Primary, Secondary, etc.)
  - Section-specific settings
  - Section heads assignment
  
- **Activities Management**
  - Create recurring activities (Sport Day, Assembly, etc.)
  - Set activity days and times
  - Assign activities to sections or school-wide
  - Activity calendar view
  
- **Class & Subject Configuration**
  - Class naming conventions
  - Subject list management
  - Department management
  - Class arms configuration
  
- **Fee Structure Configuration**
  - Fee categories (Tuition, Transport, Hostel, etc.)
  - Fee amounts per class/section
  - Payment deadlines
  - Late payment penalties
  
- **Attendance Settings**
  - Attendance marking methods (Manual, QR, RFID)
  - Attendance time windows
  - Absence notification triggers
  
- **Timetable Settings**
  - School hours (start/end time)
  - Period duration
  - Break times
  - Days of operation
  
- **Notification Settings**
  - Email configuration (SMTP)
  - SMS gateway configuration
  - Notification triggers and templates
  - Auto-notification rules
  
- **Result Settings**
  - CA/Exam ratio configuration
  - Auto-promotion rules
  - Result approval workflow
  - Report card template
  
- **User Interface Settings**
  - Theme colors
  - Dashboard widgets visibility
  - Menu customization per role
  - Default landing pages per role
  
- **System Preferences**
  - Date format
  - Time zone
  - Currency
  - Language
  - Academic calendar
  
- **Backup & Maintenance**
  - Auto-backup schedule
  - Database maintenance
  - System logs retention

## Configuration Impact
- **All changes reflect immediately across all dashboards**
- **Role-based dashboards auto-update based on configuration**
- **Students, parents, teachers see updated information in real-time**
- **Reports and analytics use current configuration**
- **Audit trail for all configuration changes**

---

# 5.4 Student Management Module

## Features
- Student admission
- Student registration
- Student ID generation
- Guardian information
- Promotion system
- Alumni archive
- Student profile management
- Student search and filtering
- Section assignment (Primary / Secondary)

---

# 5.5 Teacher Management Module

## Features
- Teacher registration
- Subject assignment
- Department assignment
- Salary records
- Teacher attendance
- Profile management

---

# 5.6 Class & Subject Management

## Features
- Create classes
- Create departments
- Create subjects
- Multi-arm class support
- Assign teachers to classes
- Assign teachers to subjects

---

# 5.7 Result Management Module

## Features
- Continuous Assessment (CA)
- Assignment scores
- Midterm scores
- Examination scores
- Automatic total calculation
- GPA/CGPA calculation
- Auto grading
- Auto remarks
- Student ranking system
- Result approval workflow
- Result locking after approval
- PDF result generation
- Excel export
- Performance analytics

## Result Structure
- CA1
- CA2
- Assignment
- Midterm
- Exam
- Total
- Grade
- Position
- Remark

---

# 5.8 Timetable Management Module

## Features
- Automatic timetable generation
- Manual timetable editing
- Conflict detection
- Teacher timetable
- Student timetable
- Daily and weekly schedules
- Classroom allocation
- Printable timetable

## Timetable Assignment Rules
- Assign by class
- Assign by subject
- Assign by teacher
- Prevent overlapping schedules
- Filter timetable by section (Primary / Secondary)

## Section Activities Schedule
- **Sport Day:** Every Wednesday for both Primary and Secondary sections
- Activities are displayed on the timetable and dashboard for the relevant section
- Admins can add/edit recurring section activities

---

# 5.9 Assignment Management Module

## Features
- Assignment upload
- Assignment submission
- Due dates
- File upload support
- Assignment grading
- Learning material upload
- PDF/video support

---

# 5.10 Attendance Management Module

## Features
- Student attendance
- Teacher attendance
- Attendance analytics
- QR code attendance
- RFID support (optional)
- Daily reports

---

# 5.11 CBT Examination Module

## Features
- Objective questions
- Timed examinations
- Auto submission
- Instant scoring
- Randomized questions
- Exam history
- Anti-cheating controls

---

# 5.12 Financial Management Module

## Features
- Fee categories
- Invoice generation
- Payment records
- Receipt printing
- Salary management
- Expense tracking
- Debtor reports
- Financial analytics
- Online payment integration

---

# 5.13 Communication Module

## Features
- Internal messaging system
- Notifications
- Email integration
- SMS integration
- Parent-teacher communication
- Announcement board

---

# 5.14 Library Management Module

## Features
- Book inventory
- Borrow and return system
- Barcode support
- Fine management

---

# 5.15 Hostel Management Module

## Features
- Hostel allocation
- Bed space tracking
- Hostel payment tracking

---

# 5.16 Transport Management Module

## Features
- Bus management
- Route management
- Driver management
- Student allocation

---

# 6. Non-Functional Requirements

## Performance
- Fast page loading
- Optimized database queries
- AJAX-based updates

## Security
- PDO prepared statements
- CSRF protection
- XSS prevention
- Secure password hashing
- Session protection

## Scalability
- Modular architecture
- API-ready structure
- Multi-school support

## Usability
- Responsive UI
- Mobile-friendly design
- Easy navigation
- User-friendly dashboards

---

# 7. Database Requirements

## Core Tables
- users
- roles
- permissions
- sections
- system_settings
- academic_sessions
- terms
- grading_scales
- students
- teachers
- parents
- classes
- subjects
- results
- attendance
- timetable
- activities
- assignments
- payments
- fee_structures
- exams
- notifications
- notification_templates
- messages
- audit_logs

## Database Standards
- Foreign keys
- Proper indexing
- Normalization
- Cascading updates
- Optimized relationships

---

# 8. API Requirements

## Features
- RESTful API support
- JSON responses
- Token authentication
- Mobile app integration support

---

# 9. UI/UX Requirements

## Design Requirements
- Modern admin dashboard (glassmorphism / neumorphism cards)
- Responsive sidebar navigation with smooth collapse/expand
- Interactive tables with hover effects
- Search and filtering with live results
- Pagination with animated transitions
- Modal CRUD operations with slide/fade animations
- Dark/light mode support with smooth toggle transition
- SweetAlert notifications with custom brand colors
- Professional animations throughout

## Animations & Interactions
- **Page transitions:** fade-in / slide-up on load
- **Sidebar:** smooth collapse with icon-only mode
- **Cards & stats:** count-up animation on dashboard load
- **Charts:** animated draw on first render (Chart.js animations)
- **Tables:** row hover highlight, skeleton loading state
- **Buttons:** ripple effect on click
- **Modals:** scale + fade entrance, slide-down exit
- **Notifications:** toast slide-in from top-right
- **Loaders:** branded spinner using `#546B41`
- **Form inputs:** floating labels, focus glow in primary green

## UI Libraries & Tools
- **CSS Framework:** Tailwind CSS or Bootstrap 5
- **Icons:** Remix Icons / Lucide Icons
- **Animations:** Animate.css + custom CSS transitions
- **Charts:** Chart.js with animated configs
- **Alerts:** SweetAlert2 (themed with brand colors)
- **Datepicker / Select:** modern styled components (Flatpickr, Tom Select)

## Brand Colors
| Role | Color | Hex |
|------|-------|-----|
| Primary | Green | `#546B41` |
| Background / Text | White | `#FFFFFF` |
| Alerts / Danger | Red | `#DC2626` |
| Accent / Headers | Maroon | `#800000` |

---

# 10. Reports & Analytics

## Reports
- Student reports
- Attendance reports
- Financial reports
- Result reports
- Teacher reports

## Analytics
- Student performance charts
- Fee collection analytics
- Attendance analytics
- Academic trends

---

# 11. Additional Advanced Features

## Optional Features
- Multi-language support
- PWA support
- Offline mode
- AI analytics
- Cloud backup
- Mobile app support
- Audit trail
- Real-time notifications

---

# 12. Suggested Project Structure

```bash
school-management-system/
│
├── app/
│   ├── controllers/
│   ├── models/
│   ├── views/
│   ├── middleware/
│   └── helpers/
│
├── config/
├── database/
├── public/
├── routes/
├── storage/
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
│
├── vendor/
└── index.php
```

---

# 13. Recommended Development Phases

## Phase 1
- Authentication
- Dashboard
- Role management
- **System Configuration Module**
- Student management

## Phase 2
- Teacher management
- Subject/class management
- Attendance system

## Phase 3
- Result management
- Timetable system
- Assignment system

## Phase 4
- Financial module
- Communication system
- Notifications

## Phase 5
- CBT system
- Reports and analytics
- API integration

---

# 14. Success Criteria

The project will be considered successful if:
- All modules are fully integrated
- Users can perform role-based operations securely
- Results and timetables work correctly
- Reports generate successfully
- System performs efficiently under multiple users
- UI is responsive and user-friendly

---

# 15. Conclusion

The Integrated School Management System aims to provide a secure, scalable, and professional platform for managing educational institutions efficiently.

The system will reduce manual work, improve communication, automate academic processes, and provide real-time analytics for better decision-making.

---

# 16. New Feature Additions (May 2026)

## 16.1 Parent Login via Child Credentials

### Description
Parents can log in using their child's email and password (as provided by the admin). The system detects the student account, looks up the linked parent record, and creates a parent-role session. If no parent record is linked, a guest parent session is created scoped to that student.

### Behaviour
- Login form unchanged — parent uses child's email + password
- System checks: if credentials match a student user → look up `student_parents` → set `role=parent` in session with `student_id` scoped
- If no parent record exists, session is set with `role=parent` and `student_id` only (view-only access)
- Normal staff/student logins are unaffected

---

## 16.2 Online Payment (Parent Dashboard)

### Description
Parents can view their child's outstanding fees and make payments online through the parent dashboard. The system integrates a payment gateway stub (Paystack/Flutterwave-ready) that can be swapped for a live key.

### Features
- Parent dashboard shows: outstanding fees, payment history, receipts
- "Pay Now" button per fee item opens a payment modal
- Payment gateway stub records the transaction and marks fee as paid
- Receipt generated automatically after successful payment
- Admin/accountant can see online payments separately from manual payments

### Database
- `payments` table gains `payment_method` column (`cash` | `online`) and `gateway_ref` column

---

## 16.3 Bulk Certificate Generator

### Description
Admin can generate graduation/completion certificates in bulk for an entire class or section. Certificates are rendered as printable HTML pages (one per student) and can be printed or saved as PDF via browser print.

### Features
- Select session, class/section, certificate type (Graduation, Completion, Merit)
- Preview certificate template with school branding
- Generate all certificates in one page (print-ready, page-break per student)
- Certificate records saved to DB to prevent duplicates
- Individual certificate re-print from student profile

### Database
- New `certificates` table: `id`, `student_id`, `type`, `session_id`, `issued_by`, `issued_at`

---

## 16.4 Class Master Score Upload + Result Workflow

### Description
Class masters upload student scores via a CSV template. The system auto-calculates totals and grades. Results are then pushed to admin for approval. Admin approves per class. After all classes are approved, the dashboard computes and displays the best student per class and overall.

### Workflow
1. Class master downloads CSV template (pre-filled with student names + subjects)
2. Class master fills in scores (CA1, CA2, Assignment, Midterm, Exam) and uploads
3. System calculates total and grade automatically using grading scale
4. Class master clicks "Push to Admin" — results status set to `pending_approval`
5. Admin sees pending classes on dashboard — approves or rejects per class
6. On approval, results locked (`is_approved=1`)
7. Dashboard shows best student per class (highest total average) and school-wide best

### Database
- `results` table gains `status` column (`draft` | `pending_approval` | `approved` | `rejected`)
- `results` table gains `pushed_at` and `approved_by` columns

---

## 16.5 Public Landing Page + Online Registration

### Description
A modern public-facing landing page accessible without login. Showcases the school, its features, and allows prospective students/parents to submit an online registration/enquiry form.

### Features
- Hero section with school name, motto, CTA buttons
- Features/modules showcase section
- About the school section
- Online registration form (name, email, phone, section interest, message)
- Submissions saved to `online_registrations` table
- Admin can view and manage submissions from the dashboard
- No login required to access the landing page

### Database
- New `online_registrations` table: `id`, `full_name`, `email`, `phone`, `section`, `message`, `status` (`new`|`contacted`|`admitted`), `created_at`

