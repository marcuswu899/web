OceanBite Virtual Kitchen - Setup & Database Information
========================================================

1. Database Connection Settings (MySQL 8.x)
-------------------------------------------
Database Name : oceanbite
Username      : oceanbite_user
Password      : oceanbite_pass
Host          : mysql (Docker network) / localhost (local MySQL)
Port          : 3306
Charset       : utf8mb4

Configuration file: config/database.php
SQL Schema & Seed : database/oceanbite.sql

2. Database Import Instructions
-------------------------------
1) Create an empty MySQL database named `oceanbite` (utf8mb4_unicode_ci) and
   grant access to `oceanbite_user` / `oceanbite_pass` (or update
   `config/database.php` to match your local MySQL credentials).
2) Import `database/oceanbite.sql` into the `oceanbite` database.
   This creates the `meals` (25 seeded menu items) and `admins` tables.

3. Admin Menu Manager
---------------------
URL      : /admin.php (also linked as "Admin" in the page footer)
Username : admin
Password : admin
Features : Add, edit, and remove menu items stored in MySQL.

4. Project Structure (inside src/)
---------------------------------
- index.php                       Main storefront page (Hero, Menu, Deep-Sea Lucky Slot)
- checkout.php                    Standalone express checkout page
- admin.php                       Administrator menu management console
- api/meals.php                   JSON endpoint returning menu items from MySQL
- config/database.php             PDO MySQL connection settings
- includes/meals_repository.php   Shared meal query and CRUD helpers
- database/oceanbite.sql          MySQL schema and seed data (25 meals + admin)
- assets/css/                     Storefront, checkout, and admin stylesheets
- assets/js/                      Interactive client logic (script.js, checkout.js)
- assets/images/ & assets/music/  Static visual (background/decoration/meals) and audio assets
