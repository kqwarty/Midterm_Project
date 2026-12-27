# Shared-hosting deployment (cPanel-compatible)

This project uses PHP 8+ and MySQL/MariaDB through PDO. It has not been uploaded or provisioned on a live host; use this guide after choosing a provider and domain.

## 1. Check hosting requirements

- PHP 8.0 or newer.
- `pdo_mysql` enabled; enable `curl` if Google/Facebook sign-in will be used.
- Apache with `.htaccess` support.
- MySQL 8.0.29+ or a compatible MariaDB release, and phpMyAdmin.
- HTTPS enabled for the production domain.

## 2. Create the production database

In the hosting control panel, create a database and a dedicated database user. Grant that user privileges on this database. Note the host, database name, username, and password; shared hosts commonly prefix database names and users with the account name.

In `config/database.local.example.php`, replace the example values and save a private copy as `config/database.local.php`. Do not upload the example file with real credentials and do not commit the private file. The root `.htaccess` blocks direct HTTP access to `config/`. Alternatively, set `PATEALAWA_DB_HOST`, `PATEALAWA_DB_NAME`, `PATEALAWA_DB_USER`, and `PATEALAWA_DB_PASSWORD` in the hosting control panel.

## 3. Import the schema

Open phpMyAdmin, select the database created above, and import `database/patealawa_db.sql`. The file is designed to be imported into an already-selected database, including cPanel-prefixed names. It creates the tables and starter products; it does not create a database or require database-creation privileges. This schema supports MySQL 8.0.29+ and compatible MariaDB versions.

For an existing installation, make a database backup first. Apply any pending SQL migration in `database/migrations/` once. The flavor-image migration assigns the matching photos already stored in `asset/image/` to the six regular milk-tea products.

## 4. Upload the application

Upload the project contents into the domain's document root (commonly `public_html`). Preserve the directory structure, including `.htaccess` files. Keep `config/database.local.php` private and ensure it is not publicly downloadable. Do not expose SQL backups, logs, receipts, or environment files.

Use the document root only for application files intended to be web-accessible. If the host allows a private directory outside `public_html`, move `storage/` there and update application configuration before enabling receipt or upload storage.

The admin SQL backup feature requires PHP `proc_open` plus the `mysqldump` and `mysql` client tools. Set `PATEALAWA_MYSQLDUMP_PATH` and `PATEALAWA_MYSQL_PATH` when they are not on `PATH`. Set `PATEALAWA_BACKUP_DIR` to a writable private directory outside `public_html` when possible; the default `storage/backups/` path is denied by the project Apache rules. The temporary MySQL option file uses the existing database credentials. Shared hosts that disable process execution cannot use SQL file backup/restore.

## 5. Verify the deployment

If the host provides SSH/terminal access, run:

```sh
php deploy/check.php
```

Then test `/`, `/customer/menu.php`, `/auth/login.php`, and `/api/products.php` on the HTTPS domain. Register a customer, place a test order, and confirm the order appears in `customer_orders` and the product stock changes. Delete any test orders or accounts when finished.

Admin login intentionally has no default account. Create an authorized user with role `admin` using a PHP-generated `password_hash()` value; do not use a plain-text password in the database.

## 6. OAuth and operations

Set the Google/Facebook client credentials and production callback URLs as described in `api/README.md`, then register those exact HTTPS callbacks with each identity provider. Keep secrets server-side. Configure regular database backups and check the hosting PHP error log when an endpoint reports an error.

Live deployment still requires the selected hosting provider, domain/document root, and authorized account access.
