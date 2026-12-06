Ikaw na pala pre mag add ng delete or edit na function para sa washing machines, tapos alisin mo na lang yung machine type kasi automatic na like magkasama na ang wash at dry sa isang machine

# Lavadera 3.0 (vanilla PHP)

This folder contains separate customer and admin portals that use PHP sessions, MySQLi, and the existing Lavadera database. No Composer install or CodeIgniter runtime is needed.

## Local setup

1. Put this folder under the web server document root and start Apache and MySQL.
2. Create the `lavadera_db` database, then import `database/lavadera_db.sql` (skip this import if you already have the Lavadera database and its data).
3. Run `database/laundry_booking_workflow.sql` against that database to add the order queue, washer/dryer assignment, pickup/delivery, onsite weighing, and order add-on fields required by the current app. It also adds any missing cycle timing and telemetry columns.
4. By default, the app connects to MySQL at `127.0.0.1:3306` as `root` with an empty password. Set `LAVADERA_DB_HOST`, `LAVADERA_DB_PORT`, `LAVADERA_DB_NAME`, `LAVADERA_DB_USER`, and `LAVADERA_DB_PASSWORD` in the PHP/Apache environment to override these settings. Set `SENSOR_API_KEY` to enable authenticated ESP32 telemetry.
5. Open `/lavadera3.0/client/` for the public landing page. Customer sign-in and registration are available at `/lavadera3.0/client/login.php` and `/lavadera3.0/client/signup.php`. The admin portal opens at `/lavadera3.0/admin/` and redirects directly to `/lavadera3.0/admin/login.php`.

The admin and client DB configuration read the same connection settings and database. On shared hosting, set the database name to the exact database name assigned by the host (which may include an account prefix).

## Existing database

If you exported the database from XAMPP, import that export first, then run `database/laundry_booking_workflow.sql` once in phpMyAdmin on the imported database. Importing the same data does not add schema changes that were never applied in XAMPP; the app needs these extra fields for order confirmation/cancellation and machine cycle controls.

The ESP32 sketch in `esp32/Machine1Vibration` now posts telemetry to the `lavadera3.0/client/api.php?action=telemetry` endpoint. Update the host/IP in that sketch for the machine where Apache is running, and configure the matching `SENSOR_API_KEY` on the PHP server and in the device sketch.
