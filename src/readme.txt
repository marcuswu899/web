OceanBite Virtual Kitchen — Quick Setup Guide

1. Database Setup (phpMyAdmin)
- Database Name : oceanbite (collation: utf8mb4_unicode_ci)
- Username      : oceanbite_user
- Password      : oceanbite_pass
- Privileges    : Grant ALL PRIVILEGES (or SELECT, INSERT, UPDATE, DELETE) on `oceanbite` to `oceanbite_user`.
- Seed Data     : Select `oceanbite` in phpMyAdmin -> open the "Import" tab -> choose `database/oceanbite.sql` -> click Import.
- Local Config  : Copy `.env.example` to `.env` and set `OCEANBITE_DB_HOST=127.0.0.1` (if using local XAMPP/MySQL).

2. How to Access Database CRUD (Admin Panel)
- URL      : /admin.php (also linked as "Admin" at the bottom footer of the homepage)
- Username : admin
- Password : admin
- Usage    : Click "Add New Meal" or any dish's "Edit" / delete button to create, update, or remove menu items in MySQL.
