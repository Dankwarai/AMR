# Integrated School Management System (PHP PDO)

A professional, enterprise-level school management system built with PHP 8 (PDO), MySQL, and modern frontend technologies. Designed to manage academic, financial, and administrative operations for both Primary and Secondary school sections.

## 🚀 Key Features

### 🏢 Core Administration
- **Role-Based Access Control:** Dedicated portals for Super Admin, Principal, Vice Principal, Teachers, Accountants, Parents, and Students.
- **System Configuration:** Dynamic branding (colors, logos), academic sessions, terms, and grading scale management.
- **User Management:** Comprehensive registration and profile management for all staff and students.

### 📚 Academic Management
- **Class & Subject Control:** Section-specific class arms and subject assignments.
- **Timetable Engine:** Conflict-aware timetable generation and manual override capabilities.
- **Result Workflow:** Class Master score upload (CSV support), auto-grading, and admin approval lifecycle.
- **CBT Examination:** Fully integrated Computer Based Testing with instant scoring and anti-cheating controls.
- **Attendance System:** Manual and QR-code based attendance tracking with real-time reporting.

### 💰 Financial Management
- **Fee Structures:** Class and term-specific fee categories (Tuition, Transport, Hostel, etc.).
- **Online Payments:** Integrated payment gateway (Paystack-ready) for parents to pay fees directly from their dashboard.
- **Payroll:** Salary management and payment tracking for staff.
- **Debt Tracking:** Real-time debtor reports and payment receipt generation.

### 🌟 Advanced Features (May 2026 Update)
- **Parent-Child Login:** Parents can log in using their child's credentials; the system automatically scopes the session to the linked student.
- **Bulk Certificate Generator:** One-click generation of Graduation and Merit certificates for entire classes.
- **Public Landing Page:** Professional front-facing site with integrated online registration and admission status tracking.
- **Glassmorphism UI:** Modern, responsive dashboard with soft-card aesthetics, animations, and dark mode support.

## 🛠 Tech Stack
- **Backend:** PHP 8.2+ (MVC Architecture, PDO for Security)
- **Database:** MySQL 8.0+
- **Frontend:** HTML5, Tailwind CSS / Bootstrap 5, Vanilla JS
- **UI Components:** Remix Icons, Lucide Icons, Chart.js, SweetAlert2, Animate.css

## 📦 Installation & Setup

1. **Database Setup:**
   - Create a MySQL database (e.g., `school_db`).
   - Import the schema from `school/database/schema.sql`.
   - Update `school/config/database.php` with your credentials.

2. **Environment Configuration:**
   - Update `school/config/app.php` with your `APP_URL`.
   - Ensure the `storage/` directory is writable by the web server.

3. **Default Login:**
   - **Super Admin:** `admin@school.com` / `password` (or as configured in `schema.sql`).

## 🧪 Testing
The project includes automated system tests using Playwright.
```bash
npm install
npx playwright test
```

## 📜 License
This project is licensed under the MIT License.
