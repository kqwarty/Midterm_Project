# PaTealawa

## Local setup

1. Place the project in `C:\xampp\htdocs\Midterm_Project`.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. In phpMyAdmin, create and select a database named `patealawa`, then import `database/patealawa_db.sql`. It creates the schema, starter product catalog, and starter inventory items; `database/sample_data.sql` is an optional repeat-safe subset for restoring a few starter products. The inventory quantities are starter values—update them to match your actual stock.
4. For an existing installation, run `database/migrations/2026_12_seed_inventory.sql`, `database/migrations/2026_12_add_store_settings.sql`, `database/migrations/2026_12_add_deleted_records.sql`, and `database/migrations/2026_12_add_database_backups.sql` in the selected database. These create the inventory, settings, recycle-bin, and saved-backup tables if needed and seed starter inventory and store details without duplicating existing records.
5. Open <http://localhost/Midterm_Project/> or <http://localhost/Midterm_Project/customer/index.php>.

The database connection uses XAMPP defaults (`127.0.0.1`, database `patealawa`, user `root`, empty password). Override them with `PATEALAWA_DB_HOST`, `PATEALAWA_DB_NAME`, `PATEALAWA_DB_USER`, and `PATEALAWA_DB_PASSWORD`.

## Project layout

- `customer/`, `auth/`, `admin/`, and `staff/` contain PHP page routes.
- `includes/` and `config/` contain shared PHP helpers and configuration.
- `api/` retains legacy PHP endpoints and filesystem-based SQL backup/restore.
- `process/` provides form-compatible routes to those endpoints.
- `assets/` contains the requested CSS, JavaScript, and image folders; the storefront's original design assets remain in `asset/image/` and are referenced by the new CSS bundles.
- `database/` contains the schema and optional starter data.

## FastAPI application API

The browser's customer/admin authentication, catalog, cart, checkout, orders, inventory, customer management, store settings, and recycle-bin actions use the FastAPI service in [fastapi/README.md](./fastapi/README.md). It uses the same XAMPP MySQL `patealawa` database as the PHP application through SQLAlchemy and PyMySQL; MySQL remains the only database. Start FastAPI alongside Apache and MySQL; Swagger UI is at `http://localhost:8000/docs`.

PHP continues to render the existing pages and establishes its page session during admin login. FastAPI maintains a signed API session cookie and writes to the same MySQL tables, so the screens and API share changes. SQL file backup/restore remains PHP-backed because it uses local MySQL client tools and the server filesystem. The previous `users/` routes and `asset/image/` resources remain for compatibility. Separate payment processing and password reset are not implemented. Staff routes currently reuse the admin dashboard and require an administrator session.

Admin deletions of products, inventory items, customers, and orders are archived in the database and can be restored from the admin panel's Recycle Bin. Run the migration above before using the feature on an existing database. It only protects deletions made after the migration; records deleted earlier require a separate database backup to recover.

For shared-host deployment, see [deploy/SHARED_HOSTING.md](./deploy/SHARED_HOSTING.md). The database can be configured through hosting environment variables or a private `config/database.local.php` file. Do not upload credentials into public source files.

## Admin sign-in

Admin login remains available at `/admin/admin-login.php`. Add an administrator with role `admin` to the `users` table before signing in. Customer accounts use the site's standard email-or-phone and password registration and login forms.

In Admin Settings, **Backup and restore** creates full SQL files with the installed `mysqldump` client, including tables, views, triggers, routines, events, keys, and records. SQL files are kept in the protected `storage/backups/` directory by default; set `PATEALAWA_BACKUP_DIR` to use another writable private server directory. The admin history lists files and offers authenticated downloads and restore actions. The browser cannot open the server's Windows Explorer, so use the displayed server path or download a file to choose a local destination.

The SQL feature uses the existing database host, name, username, and password configuration. XAMPP's `C:\xampp\mysql\bin` clients are auto-detected; otherwise set `PATEALAWA_MYSQLDUMP_PATH` and `PATEALAWA_MYSQL_PATH` to the client executable paths, or `PATEALAWA_MYSQL_BIN_DIR` to their folder. Credentials are passed through a temporary protected MySQL option file, not command-line arguments. Uploaded SQL restores use the current PHP upload limit (40 MB by default); raise both `upload_max_filesize` and `post_max_size` in `php.ini` and restart Apache for larger files. Restores require confirmation and create a timestamped safety backup first. Keep downloaded backups separately because files on the server are lost if that server or its storage is lost.

The older JSON export and MySQL snapshot options remain available under the collapsed **JSON backup and restore options** section.
