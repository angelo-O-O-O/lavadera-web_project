# Lavadera client app (CodeIgniter 4)

Run `php spark serve --host localhost --port 8080` from this folder. The customer app is served from `http://localhost:8080/`. The admin app is in the sibling `../admin` folder and runs at `http://localhost:8081/` when started separately.

Both apps use CodeIgniter 4.7 and the existing `lavadera_db` MySQL database. Update database credentials in each app's `app/Config/Database.php` if your local MariaDB credentials differ. Run Apache with `mod_rewrite` enabled and PHP 8.2 or later.

The client routes are `/`, `/login`, `/signup`, `/account`, and `/account/orders`; JSON endpoints are `/api/services`, `/api/addons`, `/api/machines`, and `POST /api/book`.

The supplied `app/Database/lavadera_db.sql` export contains `users`, `services`, and `service_addons`. The companion `app/Database/lavadera_features.sql` adds the `laundry_orders` and `washing_machines` tables required by the customer and admin dashboards. The feature schema has already been applied to the local `lavadera_db`; for a fresh database, import both SQL files in that order. The original PHP implementation remains under `app/Legacy` as a reference and is not served as an app entry point.
