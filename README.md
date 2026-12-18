# School Management System (MVP)

PHP 8+ · PDO/MySQL · Bootstrap 5 — built from the *Project Outline & System Flow* document.

## Run locally (XAMPP / Laragon)
1. Copy this folder into `htdocs` (XAMPP) or `www` (Laragon) as `school-management-system`.
2. Start Apache + MySQL. Open phpMyAdmin → **Import** → choose `database.sql` (it creates `school_sms_db`).
3. Check `config/db.php` (defaults: host `localhost`, user `root`, empty password).
4. Open `http://localhost/school-management-system`.

**Demo logins** — `admin / admin123` (full access) · `teacher1 / admin123` (attendance & grades only).
Change these passwords before any real use.

## Deploy to cPanel (Phase 4 checklist)
1. cPanel → **MySQL Database Wizard**: create DB (e.g. `school_sms_db`), a user, grant ALL privileges.
2. phpMyAdmin → select that DB → import `database.sql` (delete its first two lines, `CREATE DATABASE` / `USE`, if your host blocks them).
3. Edit `config/db.php` with the live `DB_HOST / DB_NAME / DB_USER / DB_PASS`.
4. Zip the folder → cPanel **File Manager** → upload to `public_html` (or a subdomain folder) → Extract.
5. Confirm SSL (HTTPS) is active. Run the end-to-end test sweep (login, student CRUD, attendance batch, report card, mobile view).

## Features
- Secure login (`password_verify`, session regeneration, CSRF tokens, prepared statements, output escaping)
- Dashboard: active students, faculty, classes, today's attendance %
- Classes & subjects (capacity, subject list) · Teachers (+ optional login account) · Students (auto code `STD-YYYY-NNN`, search, soft delete)
- Batch attendance (`INSERT … ON DUPLICATE KEY UPDATE`) + monthly/daily reports
- Grades entry per class/term/subject, printable report card (letter grade, pass/fail, average)
- Roles: admin sees everything; teachers can mark attendance, enter grades and view reports

## Notes / small additions to the outline's schema
`classes.subjects` and `students.status` (for soft-delete) were added alongside the outline's schema (`classes.capacity`, `students.gender`, `students.created_at`). Academic terms: `Term 1`, `Term 2`, `Final Term`. Grade scale: `A` (90–100), `B` (80–89.9), `C` (70–79.9), `D` (60–69.9), `F` (<60), pass mark 60% (edit `grade_for()` in `includes/functions.php`).
