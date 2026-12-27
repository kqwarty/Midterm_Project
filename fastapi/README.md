# PaTealawa FastAPI

This service runs alongside the existing PHP application and reads its existing XAMPP MySQL `patealawa` database. It does not create, migrate, or modify database tables.

## Runtime layout

```mermaid
flowchart LR
   client[Swagger UI / Postman] --> api[FastAPI on Windows or Docker]
   api --> orm[SQLAlchemy + PyMySQL]
   php[PaTealawa PHP app] --> db[(XAMPP MySQL: patealawa)]
   orm --> db
```

Both applications use the same MySQL service on the Windows host. The optional Docker Compose setup also connects to that existing database; it does not create a second catalog.

## ORM data flow

```mermaid
flowchart LR
      client[Postman / Swagger] --> route[FastAPI route and query validation]
      route --> model[SQLAlchemy Product model]
      model --> db[(MySQL products table)]
      db --> model
      model --> schema[Pydantic ProductRead / ProductPage]
      schema --> client
```

The SQLAlchemy model maps the existing `products` table. Pydantic response models define which fields the API returns; they are separate from the database mapping.

## Current project structure

```text
fastapi/
   app/
      __init__.py
      config.py
      database.py
      main.py
      models.py
      schemas.py
   tests/
      test_api.py
   .env.example
   requirements.txt
```

As the API grows, routes and database operations can move into dedicated `api/`, `services/`, and `db/` packages without changing the existing PHP application or MySQL schema.

## Run on Windows

1. Start MySQL in the XAMPP Control Panel and import `../database/patealawa_db.sql` if the database has not been created yet.
2. From this directory, create and install the isolated Python environment:

   ```powershell
   py -3.14 -m venv .venv
   .\.venv\Scripts\python.exe -m pip install -r requirements.txt
   ```

3. If the PHP application uses custom database credentials, copy `.env.example` to `.env` and set the same `PATEALAWA_DB_*` values. The defaults match the XAMPP setup documented in the root README (`127.0.0.1`, `patealawa`, `root`, empty password). Keep `.env` private; it is ignored by this folder's `.gitignore`.
4. Start the API:

   ```powershell
   .\.venv\Scripts\python.exe -m uvicorn app.main:app --reload
   ```

5. Open <http://127.0.0.1:8000/docs> for Swagger UI. The service is bound to localhost by default.

## Run with Docker

1. Start MySQL in the XAMPP Control Panel and make sure the `patealawa` database is available.
2. From this directory, copy `.env.example` to `.env` and set the database credentials if they differ from the XAMPP defaults. `PATEALAWA_DOCKER_DB_HOST` should be `host.docker.internal` for XAMPP running on this Windows machine.
3. Build and start the API:

   ```powershell
   docker compose up --build
   ```

4. In Postman, send `GET http://localhost:8000/health` to verify the API and database connection. Try `GET http://localhost:8000/api/v1/products` for the product list, or open <http://localhost:8000/docs>.

The port is published on the local machine only. If `/health` reports a database connection failure, check that XAMPP MySQL is listening on port 3306 and that Windows Firewall permits Docker Desktop to reach it. Stop the container with `Ctrl+C`, or run `docker compose down` in another terminal.

## API and authentication

- `GET /health` verifies that the configured database and `products` table are reachable.
- `GET /api/v1/products` lists products with `offset`, `limit` (1-100), `search`, `category_id`, `menu_group`, and `status` filters.
- `GET /api/v1/products/{product_id}` returns one product or a 404 response.
- `POST /api/v1/products` creates a product.
- `PUT /api/v1/products/{product_id}` replaces all writable product fields.
- `PATCH /api/v1/products/{product_id}` updates only the supplied fields.
- `DELETE /api/v1/products/{product_id}` deletes a product.
- `/api/v1/auth/admin/*` provides administrator login, session inspection, and logout.
- `/api/v1/auth/customers/*` provides customer registration, login, session inspection, and logout.
- `/api/v1/menu/products`, `/api/v1/customer/profile`, `/api/v1/customer/orders`, and `/api/v1/cart` serve storefront data and customer workflows.
- `/api/v1/admin/products`, `/api/v1/admin/inventory`, `/api/v1/admin/customers`, `/api/v1/admin/orders`, `/api/v1/admin/settings`, and `/api/v1/admin/trash` serve the admin dashboard.
- `/api/v1/store/settings` exposes the public store profile.

Authentication uses signed, HttpOnly session cookies. Admin mutations require an admin session. Passwords use PHP-compatible bcrypt hashes, so accounts created through either backend can sign in through both. Set `PATEALAWA_SESSION_SECRET` to a private random value and use HTTPS with `PATEALAWA_SESSION_HTTPS_ONLY=true` outside local development. The FastAPI CORS allowlist defaults to the local XAMPP origins; adjust `PATEALAWA_CORS_ORIGINS` if the site runs elsewhere.

Validation failures return 422 responses, conflicts return 409 responses, missing records return 404 responses, and database connection failures return 503 responses without exposing credentials. Product response models intentionally omit the potentially large `image_data` column; the admin product route includes it for the dashboard. FastAPI writes to the same MySQL tables used by the PHP application. SQL file backup/restore remains on the existing PHP endpoint because it requires local filesystem and MySQL client access.

Run the local tests from this directory:

```powershell
.\.venv\Scripts\python.exe -m pytest
```

This service uses only the existing XAMPP MySQL database. Docker is optional; the PHP application and FastAPI share the same catalog whether FastAPI runs in its Windows virtual environment or in Docker.