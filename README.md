# Lavadera

This folder contains the two CodeIgniter 4 apps. Run each in a separate terminal from the project root:

```powershell
cd client
php spark serve --host localhost --port 8080
```

In a second terminal:

```powershell
cd admin
php spark serve --host localhost --port 8081
```

The client app is at `http://localhost:8080/`; the admin app is at `http://localhost:8081/`.

Each app keeps its own dependencies, configuration, and `spark` entry point. Both use the `lavadera_db` MySQL database. Update database credentials in each app's `app/Config/Database.php` if needed. Run Apache with `mod_rewrite` enabled and PHP 8.2 or later.

The client login forwards administrator accounts to the admin app. The admin app shares the client session files so the signed-in administrator remains recognized. For a fresh database, import `client/app/Database/lavadera_db.sql` followed by `client/app/Database/lavadera_features.sql` to enable order and machine features.
