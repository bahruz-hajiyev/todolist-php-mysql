# Back-End Task Manager (To-Do List) — PHP & MySQL

A pure PHP 8 (OOP + PDO) and MySQL/MariaDB relational task management web application developed for the UFAZ / University of Strasbourg Back-End Web Programming course.

## Key Features
- **Relational MySQL Database (9 tables)** including two Many-to-Many relationships (`tasks_categories`, `tasks_tags`), foreign keys, timestamps (`createdAtTask`, `updatedAtTask`), and archiving (`isArchivedTask`).
- **Pure PHP 8 OOP Architecture:** Custom entity classes (`Database`, `Task`, `Category`, `Priority`, `Status`, `Difficulty`, `Tag`) without any PHP or JS frameworks.
- **Security Best Practices:** PDO with `ATTR_EMULATE_PREPARES = false` (SQL Injection protection), `htmlspecialchars` XSS output escaping, CSRF tokens stored in `$_SESSION`, server-side validation, and credential isolation via `.gitignore`.
- **Server-Side Filtering, Search & Sorting:** All filters, status counters, overdue/upcoming alerts, completion rates, and archive views run strictly via PHP and SQL queries, persisted in PHP Sessions.
- **Interactive Analytics & Export:** Filtered SQL aggregations visualized with Chart.js (Status, Priority, Category, Monthly Productivity), one-click CSV export, and printable summary view.

## Local / Remote Setup
1. Import `database/schema.sql` into MySQL/MariaDB.
2. Copy `config/db.example.php` to `config/db.php` and set your database credentials.
3. Serve the project with Apache/PHP 8+ (or `php -S 127.0.0.1:8000`).
