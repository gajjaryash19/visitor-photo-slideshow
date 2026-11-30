# Visitor Photo Slideshow System

A college assignment project built with Core PHP, MySQL, HTML, CSS and JavaScript.

## Local setup (XAMPP)

1. Copy this folder into XAMPP's `htdocs` directory.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Open phpMyAdmin at `http://localhost/phpmyadmin/`.
4. Import `database/schema.sql` using the Import tab.
5. Copy `.env.example` to `.env` in the project root.
6. Update the database credentials in `.env` if your local MySQL settings differ.
7. Test the connection at `http://localhost/visitor-photo-slideshow/tests/db_test.php`.

Default XAMPP settings often use host `localhost`, user `root`, and an empty password. Use the credentials configured on your own machine.

## Current stage

Phase 1 creates the database schema and verifies the PHP-to-MySQL connection. Visitor registration, uploads and slideshow features will be added in later development phases.