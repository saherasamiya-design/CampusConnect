# CampusConnect — Campus Event Management System
CSE 3120 | ULAB | Fall 2026

## Run on Windows (XAMPP)
1. Install XAMPP with PHP 8+ and MySQL/MariaDB. Start Apache and MySQL.
2. Extract this folder to C:\xampp\htdocs\campus-events.
3. Open http://localhost/phpmyadmin and select Import. Choose database.sql and click Import/Go.
4. Open http://localhost/campus-events/ in a browser. Sample events are fictional and dated relative to import.
5. Create a student account, sign in, register, view My registrations, and cancel.
6. To create an admin, first create a separate account (e.g. admin@example.com) with a strong password. In phpMyAdmin select campus_events, open SQL, and execute:
   `UPDATE users SET role='admin' WHERE email='admin@example.com';`
   Sign in with that account. Admin appears in navigation. Add, edit or delete events. Deleting an event also deletes its registrations.
7. If MySQL uses a different username/password, edit config.php locally. Do not commit real credentials.

## Files
- index.php: routes, request handlers and HTML views
- config.php: PDO connection, session and security helpers
- database.sql: schema and demo data
- style.css: responsive layout
- Confirmation pages are rendered by PHP; no JavaScript is required.

## Verification checklist
Create student and admin accounts; try invalid login; search/filter; register twice (only one row); cancel (including Go back and Confirm); add/edit/delete an event; try admin URL as student (403); resize browser to mobile width. PHP syntax checked; live MySQL/browser testing must be completed locally. Use fictional data only.

## GitHub
Create an empty repository named campus-events. Open terminal inside this folder and run:
```
git init
git add .
git commit -m "Build campus event management system"
git branch -M main
git remote add origin https://github.com/YOUR_USERNAME/campus-events.git
git push -u origin main
```
Replace YOUR_USERNAME. Authenticate when prompted. Add the real repository URL to the report. Do not publish personal data or database exports. Review and understand the code, adapt it yourself, and disclose AI assistance according to course rules.
