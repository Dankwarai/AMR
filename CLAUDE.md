# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

Amina Royal Academy (AMR) — a PHP 8.2 MVC school management system served under `/school` on Apache/Nginx. It handles academic, financial, and administrative operations for Primary and Secondary sections.

## Commands

### Running Tests (Playwright)
```bash
npm install                   # first time only
npx playwright test           # run all tests (requires Apache running at http://localhost/school)
npx playwright test --grep "Auth"          # run a single describe block by name
npx playwright test tests/system.spec.ts   # run a specific test file
npx playwright show-report                 # view HTML report after a run
```

Tests expect the app at `http://localhost/school` and log in as `admin@school.com` / `Admin@1234`.

### Database Setup
```bash
# Import schema once
mysql -u root -p school_db < school/database/schema.sql

# Apply performance indexes
mysql -u root -p school_db < school/database/add_indexes.sql
```

## Architecture

### Request Lifecycle
```
Apache → school/index.php → autoload.php → Router → controllers\XxxController@method
```

`index.php` bootstraps constants (`ROOT`, `APP`, `APP_URL`), loads `.env`, starts sessions with secure cookie params, then hands off to `Router::dispatch()`.

### MVC Structure (`school/`)
- **`app/Router.php`** — Regex-based router. Routes defined in `routes/web.php` as `$router->get('/path', 'Controller@method')`. URL params like `{id}` are extracted and cast to `int` if numeric. All POST routes validate a CSRF token before dispatch.
- **`app/Controller.php`** — Base controller. Provides `view()`, `redirect()`, `json()`, `input()`, `audit()`, `csrfField()`, and lazy-cached `settings()` (reads `system_settings` table once per request).
- **`app/Model.php`** — Base model wrapping PDO. Provides `find()`, `all()`, `insert()`, `update()`, `delete()`, plus `updateWithAudit()` and `deleteWithAudit()` which record diffs to the `audit_logs` table.
- **`app/Database.php`** — PDO singleton. Config read from `config/database.php` which pulls from env vars (`DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).
- **`app/middleware/Auth.php`** — Static auth/RBAC helper. Call `Auth::require()` to enforce login; `Auth::role('teacher', 'principal')` to enforce role; `Auth::sectionWhere('column')` to get a SQL fragment scoping queries to the logged-in user's section. `super_admin` and `proprietor` bypass all role/section checks.
- **`app/helpers/Mailer.php`** — Email helper.
- **`autoload.php`** — `spl_autoload_register` mapping namespaces: `controllers\`, `models\`, `middleware\`, `helpers\` → `app/{dir}/`.

### Controllers & Models
Controllers live in `app/controllers/`, models in `app/models/`. All controller classes are resolved with the `controllers\` namespace prefix (e.g., route action `'StudentController@index'` loads `controllers\StudentController`). Models extend the base `Model` and set `$this->table`.

### Views
Views live in `app/views/`. `Controller::view('path/to/view', $data)` wraps content with `views/layouts/header.php` and `views/layouts/footer.php`, extracting `$data` into local variables. The `$settings` array (from `system_settings` table) is automatically available in every view.

### RBAC & Section Scoping
Users have a multi-role pivot (`user_roles` table). A user can belong to multiple roles simultaneously. The session stores `$_SESSION['user']['roles']` as an array. Section-scoped roles (Principal, Vice Principal, etc.) are bound to a `section_id`; `super_admin` operates across all sections but can temporarily set `$_SESSION['active_section_id']` to filter.

### Configuration
- `school/.env` — DB credentials (git-ignored; copy from `.env.example`)
- `school/config/database.php` — reads env vars; falls back to hardcoded defaults
- `school/config/app.php` — defines `APP_URL` dynamically from `$_SERVER['HTTP_HOST']`, timezone (`Africa/Lagos`), and brand color constants

### Cron Jobs
- `school/cron/birthday_wishes.php` — sends birthday emails to students/staff
- `school/cron/log_rotate.php` — rotates application logs

### Payment Integration
Paystack is the configured payment gateway. The webhook endpoint is `POST /api/paystack-webhook` → `ApiController@paystackWebhook`.

## Key Conventions

- **CSRF**: Every POST form must include `<?= $this->csrfField() ?>`. The router rejects POSTs with a mismatched token with HTTP 419.
- **SQL**: Always use PDO prepared statements. Never interpolate user input into queries.
- **Audit logging**: Use `Model::updateWithAudit()` / `deleteWithAudit()` (or `Controller::audit()`) for any sensitive mutation — it records before/after diffs and IP address.
- **Section isolation**: Use `Auth::sectionWhere('table.section_id')` when listing records that must be scoped to the logged-in user's section, so a Principal cannot see another section's data.
- **Redirects**: Use `$this->redirect('/relative-path')` (prepends `APP_URL` automatically).
