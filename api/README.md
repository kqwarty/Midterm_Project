# PaTealawa local setup

## Start the site

1. Put the project folder at `C:\xampp\htdocs\Midterm_Project`.
2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. Open the setup page: <http://localhost/Midterm_Project/>.
4. In phpMyAdmin, create and select the `patealawa` database, then import `database/patealawa_db.sql`. The script creates the required tables and starter products. It uses `CREATE TABLE IF NOT EXISTS` and `INSERT IGNORE`; importing it again does not clear existing data or overwrite existing products with the same SKU.

The database connection defaults are XAMPP's usual `127.0.0.1`, database `patealawa`, username `root`, and an empty password. To use different settings, set `PATEALAWA_DB_HOST`, `PATEALAWA_DB_NAME`, `PATEALAWA_DB_USER`, and `PATEALAWA_DB_PASSWORD` in the PHP environment. The connection is configured in `api/config/config.php`.

The legacy PHP product endpoint remains available at <http://localhost/Midterm_Project/api/products.php>. The browser application uses the FastAPI routes at <http://localhost:8000/docs> for its customer/admin authentication and catalog workflows; start FastAPI from `fastapi/README.md`.

## Shared menu data

All customer menu pages and the admin product catalog use the same `products` table through FastAPI. The legacy PHP actions remain available for compatibility. Each menu page filters those shared records by its menu group, so an admin product edit is reflected on the storefront. Add or update products in the admin panel rather than editing static menu markup.

Customer signup and sign-in use `accounts` through FastAPI. Checkout reads current product prices and stock, saves orders in `customer_orders`, and deducts product stock in one database transaction. Customers can only see their own orders. Ingredient/supply stock is stored separately in `inventory`; checkout does not deduct ingredients because recipe quantities are not configured.

Customer registration and sign-in use email-or-phone and password. Social sign-in is not supported.

Admin sign-in is at <http://localhost/Midterm_Project/admin/admin-login.php>. The SQL setup creates the `users` table but intentionally does not create a default administrator account; add an authorized user with role `admin` before signing in. Admin API mutations require a FastAPI session. Existing browser-storage cart/profile records are not automatically migrated. Shop settings are stored in MySQL; run `database/migrations/2026_12_add_store_settings.sql` for an existing database.
