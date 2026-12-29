# Campus Food Surplus & Donation Tracker
ICT Expo 5.0 · TICT3153 Software Engineering · D.DL.N. Dissanayaka (2022/ICTS/24)

Mobile-first web app where campus canteens and event hosts post surplus food and students/staff reserve portions privately, with food-safety rules, allergen information, live in-page updates and code-based pickup verification.

**Stack:** HTML5 · CSS3 · vanilla JavaScript (frontend) · PHP 8 + PDO (backend) · MySQL · Figma (design) · GitHub, VS Code

## Setup (XAMPP)
1. Copy this folder into `htdocs/`, start Apache + MySQL.
2. Import `sql/schema.sql` in phpMyAdmin.
3. Adjust host/port/password in `config/db.php` if needed, then open `public/check_db.php` to verify the connection (delete it before submitting).
4. Open `http://localhost/campus-food-tracker/public/`

Demo accounts (password `Demo@1234`): `admin@campus.lk`, `canteen@campus.lk` (vendor), `student@campus.lk`.

## Key design decisions (details in `docs/system-rules.md`)
- **Food safety:** eat-by time <= 4 h after preparation; pickup closes >= 30 min before eat-by; mandatory ingredients note, allergen ticks and vendor safety declaration; automatic expiry.
- **Alerts:** in-page only (Server-Sent Events + 30 s polling fallback, toast, tab-title counter). No email or push.
- **Verification:** one-time 6-character pickup code, entered by the vendor in the dashboard; unused reservations become no-shows when the window closes.
- **Security:** password hashing, prepared statements, CSRF tokens, escaped output, role checks, row-locked reservations.

## Documents
`docs/system-rules.md` (rules and decisions) · `docs/testing-plan.md` (test plan, 32 cases, usability study). Add SRS, diagrams, test log and poster here too.
