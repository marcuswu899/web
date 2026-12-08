OceanBite Virtual Kitchen - Database & Admin Panel Guide
========================================================

1. Database Credentials & Connection Settings (MySQL 8.x)
---------------------------------------------------------
Database Name : oceanbite
Username      : oceanbite_user
Password      : oceanbite_pass
Host          : mysql (Docker network) OR localhost / 127.0.0.1 (local MySQL / XAMPP)
Port          : 3306
Charset       : utf8mb4 (collation: utf8mb4_unicode_ci)

Key Files:
- Environment File  : .env (template: .env.example; blocked from HTTP via .htaccess)
- Connection Config : config/database.php
- Shared DB Layer   : includes/meals_repository.php
- Schema & Seed SQL : database/oceanbite.sql


2. How to Import the Database (database/oceanbite.sql)
------------------------------------------------------
Important Note:
`database/oceanbite.sql` intentionally leaves `CREATE DATABASE` and `USE`
commented out at the top so it can be imported safely into ANY pre-selected
database name without requiring `CREATE DATABASE` privileges.

Method A — Using phpMyAdmin:
1) Log into phpMyAdmin (e.g., http://localhost:8080 or http://localhost/phpmyadmin)
   with your MySQL root account (or an account with privileges on `oceanbite`).
2) Create a new database named `oceanbite` with collation `utf8mb4_unicode_ci`
   (or select your existing target database).
3) Click the `oceanbite` database in the left sidebar -> open the "Import" tab.
4) Select `database/oceanbite.sql` and click "Import" / "Go".
5) Verify two tables were created:
   - `meals`  : 25 seeded menu items (14 staples, 11 drinks-snacks)
   - `admins` : 1 seeded administrator account (`admin` / `admin`)

Method B — Using MySQL CLI:
1) Create the database and user (if not already created):
   CREATE DATABASE IF NOT EXISTS `oceanbite`
     CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER IF NOT EXISTS 'oceanbite_user'@'%' IDENTIFIED BY 'oceanbite_pass';
   GRANT ALL PRIVILEGES ON `oceanbite`.* TO 'oceanbite_user'@'%';
   FLUSH PRIVILEGES;
2) Import the schema and seed data:
   mysql -u oceanbite_user -p oceanbite < database/oceanbite.sql


3. Database Connection Notes & How to Log In
--------------------------------------------
How PHP Connects (`config/database.php` + `.env`):
- PHP uses PDO (`pdo_mysql`) with strict settings:
  `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, and `ATTR_EMULATE_PREPARES => false`.
- Configuration resolution order (highest priority first):
  1) System / Docker environment variables (`OCEANBITE_DB_*`)
  2) `.env` file in the `src/` root (parsed natively by PHP with zero dependencies)
  3) Built-in fallback defaults in `config/database.php`
- Variables supported:
  `OCEANBITE_DB_HOST`, `OCEANBITE_DB_PORT`, `OCEANBITE_DB_NAME`,
  `OCEANBITE_DB_USER`, `OCEANBITE_DB_PASS`.

Important for Local XAMPP / WAMP / Non-Docker Environments:
- Copy `.env.example` to `.env` (if not present) and change `OCEANBITE_DB_HOST`
  from `mysql` to `127.0.0.1` (or `localhost`), then adjust `OCEANBITE_DB_NAME`,
  `OCEANBITE_DB_USER`, and `OCEANBITE_DB_PASS` to match your local MySQL server.
  Changes take effect immediately without restarting Apache.
- Make sure PHP's `pdo_mysql` and `fileinfo` extensions are enabled in `php.ini`.

Logging into the Database Directly:
- Via phpMyAdmin: enter Username `oceanbite_user` and Password `oceanbite_pass`
  (or your MySQL `root` credentials).
- Via MySQL CLI:
  mysql -h 127.0.0.1 -P 3306 -u oceanbite_user -p oceanbite


4. Admin Menu Management Console (/admin.php)
---------------------------------------------
Access & Login Credentials:
- URL      : /admin.php (also accessible via the "Admin" link in the site footer)
- Username : admin
- Password : admin

What You Can Do in the Admin Panel:
The admin console is dedicated exclusively to managing the restaurant menu:
1) View All Dishes:
   Displays a table of every meal currently stored in the `meals` table
   (thumbnail, name, description, category badge, price in NT$, and Edit/Delete buttons).
2) Add a New Dish:
   Fill out Meal Name, Category (`Staples` or `Drinks & Snacks`), Price (NT$),
   Description, and choose an image from `assets/images/meals/` (defaults to
   `1.jpg`) OR upload a new JPG/PNG/WebP image, then click "Add Meal".
3) Edit an Existing Dish:
   Click "Edit" on any row (`/admin.php?edit=<id>`). The left form populates
   with that dish's current database record. Modify any field (or pick/upload
   a new image) and click "Save Changes" (or "Cancel" to exit edit mode).
4) Delete a Dish:
   Click the trash icon on any row and confirm the browser prompt to remove
   the record from MySQL.

Image Upload Rules (2 MB Limit):
- Allowed formats: JPG, PNG, WebP (verified by real MIME type via PHP `finfo`).
- Maximum file size: 2 MB (matching PHP's default `upload_max_filesize = 2M`).
- If a file larger than 2 MB is selected, the UI immediately displays an inline
  warning showing the file size and disables form submission.
- Valid uploads are saved into `assets/images/meals/` with a sanitized filename
  (e.g., `Meal-Name-YYYYMMDDHHMMSS.jpg`), so `assets/images/meals/` must be
  writable by the web server user (e.g., `www-data`).


5. How the Admin Panel Interacts with MySQL
-------------------------------------------
1) Authentication (`admins` table):
   - Submitting the login form sends a `POST` request with `action=login` and
     a session-bound CSRF token.
   - `admin.php` runs a prepared statement:
     `SELECT id, username, password FROM admins WHERE username = :username LIMIT 1`
   - Password is checked with `hash_equals()`. On success, `session_regenerate_id(true)`
     is called and `$_SESSION['admin_logged_in'] = true` is set.

2) Menu CRUD Operations (`meals` table via `includes/meals_repository.php`):
   - Every create, update, and delete request requires an authenticated session
     and a valid `csrf_token`.
   - CREATE (`action=create_meal`):
     Validates fields, optionally saves uploaded image, calls `generateUniqueSlug()`
     to guarantee a unique `slug`, and executes a prepared `INSERT INTO meals (...)`.
   - READ (`fetchAllMeals()` / `findMealById()`):
     Reads ordered rows (`ORDER BY id ASC`) for the admin table and edit form.
   - UPDATE (`action=update_meal`):
     Validates fields, regenerates a collision-safe `slug` if renamed, and executes
     a prepared `UPDATE meals SET ... WHERE id = :id`.
   - DELETE (`action=delete_meal`):
     Executes a prepared `DELETE FROM meals WHERE id = :id`.
   - After every write, `admin.php` uses the Post-Redirect-Get (PRG) pattern
     (`header('Location: admin.php')`) with a one-time flash message so refreshing
     the page never resubmits a write operation.

3) Real-Time Storefront Synchronization:
   - Because `index.php`, `checkout.php`, and `api/meals.php` all read live
     records from the same `meals` table via `includes/meals_repository.php`,
     any dish added, edited, or deleted in `admin.php` immediately appears on
     the storefront menu, category filters, Deep-Sea Lucky Slot machine, and
     checkout pricing on the next page load.


6. Project Structure (inside src/)
----------------------------------
- index.php                       Main storefront (Hero, Menu, Top-Selling, Deep-Sea Slot)
- checkout.php                    Standalone express checkout page
- admin.php                       Administrator menu management console
- api/meals.php                   Read-only JSON endpoint returning meals from MySQL
- config/database.php             PDO MySQL connection settings
- includes/meals_repository.php   Shared meal query, slug, and CRUD helpers
- database/oceanbite.sql          MySQL schema and seed data (25 meals + admin)
- assets/css/                     Storefront, checkout, and admin stylesheets
- assets/js/                      Interactive client logic (script.js, checkout.js)
- assets/images/ & assets/music/  Static visual (background/decoration/meals) and audio assets
