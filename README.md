# Lavadera 3.0 (vanilla PHP)

This folder contains separate customer and admin portals that use PHP sessions, MySQLi, and the existing Lavadera database. No Composer install or CodeIgniter runtime is needed.

## Local setup

1. Put this folder under the web server document root and start Apache and MySQL.
2. Create the `lavadera_db` database, then import `client/config/lavadera_db.sql` (skip this import if you already have the Lavadera database and its data).
3. Run `client/config/lavadera_features.sql` against the database to add the machine telemetry, cycle timing, and scheduled booking fields used by the current application.
4. Run `client/config/lavadera_notifications.sql` to enable customer notification preferences and order status notifications.
5. Run `database/laundry_booking_workflow.sql` once to enable service-first booking, machine queues, add-ons, pickup/delivery details, onsite weighing, and processing notifications.
6. By default, the app connects to MySQL at `127.0.0.1:3306` as `root` with an empty password. Set `LAVADERA_DB_HOST`, `LAVADERA_DB_PORT`, `LAVADERA_DB_NAME`, `LAVADERA_DB_USER`, and `LAVADERA_DB_PASSWORD` in the PHP/Apache environment to override these settings. Set `SENSOR_API_KEY` to enable authenticated ESP32 telemetry.
7. Open `/lavadera3.0/client/` for the public landing page. Customer sign-in and registration are available at `/lavadera3.0/client/login.php` and `/lavadera3.0/client/signup.php`. The admin portal opens at `/lavadera3.0/admin/` and redirects directly to `/lavadera3.0/admin/login.php`.

The SQL files are kept in `client/config` and `admin/config` to match the existing folder layout. The client database files are the canonical copies. The admin and client DB configuration read the same connection settings and database.

## Existing database

If the older project has already created `lavadera_db`, keep using that database. Apply the two additional SQL files in order (`lavadera_features.sql`, then `lavadera_notifications.sql`) if their columns/tables are not already present. The feature migration is designed to be safe to run on an existing database.

The ESP32 sketch in `esp32/Machine1Vibration` now posts telemetry to the `lavadera3.0/client/api.php?action=telemetry` endpoint. Update the host/IP in that sketch for the machine where Apache is running, and configure the matching `SENSOR_API_KEY` on the PHP server and in the device sketch.
