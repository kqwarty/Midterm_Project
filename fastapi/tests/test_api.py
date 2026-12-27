import asyncio
from typing import Any

import httpx
import pytest
import bcrypt
from sqlalchemy import create_engine
from sqlalchemy.orm import sessionmaker
from sqlalchemy.pool import StaticPool

from app.database import get_db
from app.main import app
from app.models import AdminUser, Base, Product, StoreSettings


@pytest.fixture(autouse=True)
def test_database() -> Any:
    engine = create_engine(
        "sqlite://",
        connect_args={"check_same_thread": False},
        poolclass=StaticPool,
    )
    Base.metadata.create_all(engine)
    test_session = sessionmaker(bind=engine, autoflush=False, expire_on_commit=False)
    with test_session() as session:
        admin_hash = bcrypt.hashpw(b"test-password", bcrypt.gensalt()).decode("ascii")
        session.add(
            AdminUser(
                user_id=1,
                username="test-admin",
                password=admin_hash.replace("$2b$", "$2y$", 1),
                role="admin",
                full_name="Test Admin",
            )
        )
        session.add(
            Product(
                product_id=1,
                category_id=1,
                sku="CHECKOUT-001",
                product_name="Checkout Milk Tea",
                price="45.00",
                status="Available",
                image_path="milk.jpg",
                image_data=None,
                menu_group="Milk Tea",
                offer_type="regular",
                stock_quantity=10,
            )
        )
        session.add(
            StoreSettings(
                setting_id=1,
                shop_name="PaTealawa",
                phone="",
                address="",
                operating_hours="",
                announcement="",
            )
        )
        session.commit()

    def override_get_db():
        with test_session() as session:
            yield session

    app.dependency_overrides[get_db] = override_get_db
    yield
    app.dependency_overrides.clear()
    engine.dispose()


def request(method: str, url: str, **kwargs: Any) -> httpx.Response:
    async def send() -> httpx.Response:
        async with httpx.AsyncClient(
            transport=httpx.ASGITransport(app=app),
            base_url="http://testserver",
        ) as client:
            return await client.request(method, url, **kwargs)

    return asyncio.run(send())


def test_root_has_docs_and_health_links() -> None:
    response = request("GET", "/")

    assert response.status_code == 200
    assert response.json()["docs"] == "/docs"
    assert response.json()["health"] == "/health"


def test_product_list_validates_pagination_without_database_access() -> None:
    response = request("GET", "/api/v1/products", params={"limit": 0})

    assert response.status_code == 422


def test_product_id_must_be_positive() -> None:
    response = request("GET", "/api/v1/products/0")

    assert response.status_code == 422


def test_product_crud_lifecycle() -> None:
    product = {
        "category_id": 1,
        "sku": "TEST-001",
        "product_name": "Test Milk Tea",
        "price": "45.00",
        "menu_group": "Milk Tea",
    }

    async def exercise() -> None:
        async with httpx.AsyncClient(
            transport=httpx.ASGITransport(app=app),
            base_url="http://testserver",
        ) as client:
            login = await client.post(
                "/api/v1/auth/admin/login",
                json={"username": "test-admin", "password": "test-password"},
            )
            assert login.status_code == 200

            created = await client.post("/api/v1/products", json=product)
            assert created.status_code == 201
            product_id = created.json()["product_id"]
            assert created.json()["stock_quantity"] == 0

            fetched = await client.get(f"/api/v1/products/{product_id}")
            assert fetched.status_code == 200
            assert fetched.json()["sku"] == "TEST-001"

            patched = await client.patch(f"/api/v1/products/{product_id}", json={"price": "55.00"})
            assert patched.status_code == 200
            assert patched.json()["price"] == "55.00"

            replaced = await client.put(
                f"/api/v1/products/{product_id}",
                json={**product, "sku": "TEST-002", "product_name": "Updated Milk Tea"},
            )
            assert replaced.status_code == 200
            assert replaced.json()["sku"] == "TEST-002"

            deleted = await client.delete(f"/api/v1/products/{product_id}")
            assert deleted.status_code == 204
            assert (await client.get(f"/api/v1/products/{product_id}")).status_code == 404
            trash = await client.get("/api/v1/admin/trash")
            product_record = next(row for row in trash.json()["records"] if row["name"] == "Updated Milk Tea")
            restored = await client.post("/api/v1/admin/trash", json={"id": product_record["id"]})
            assert restored.status_code == 200
            assert (await client.get(f"/api/v1/products/{product_id}")).status_code == 200

    asyncio.run(exercise())


def test_product_update_requires_a_non_null_field() -> None:
    async def exercise() -> tuple[int, int]:
        async with httpx.AsyncClient(
            transport=httpx.ASGITransport(app=app),
            base_url="http://testserver",
        ) as client:
            await client.post(
                "/api/v1/auth/admin/login",
                json={"username": "test-admin", "password": "test-password"},
            )
            empty = await client.patch("/api/v1/products/1", json={})
            null_value = await client.patch("/api/v1/products/1", json={"price": None})
            return empty.status_code, null_value.status_code

    empty_status, null_status = asyncio.run(exercise())

    assert empty_status == 422
    assert null_status == 422


def test_duplicate_product_sku_returns_conflict() -> None:
    payload = {
        "category_id": 1,
        "sku": "DUPLICATE-001",
        "product_name": "First Product",
        "price": "10.00",
        "menu_group": "Milk Tea",
    }

    async def exercise() -> tuple[int, int]:
        async with httpx.AsyncClient(
            transport=httpx.ASGITransport(app=app),
            base_url="http://testserver",
        ) as client:
            await client.post(
                "/api/v1/auth/admin/login",
                json={"username": "test-admin", "password": "test-password"},
            )
            first = await client.post("/api/v1/products", json=payload)
            duplicate = await client.post(
                "/api/v1/products",
                json={**payload, "product_name": "Second Product"},
            )
            return first.status_code, duplicate.status_code

    first_status, duplicate_status = asyncio.run(exercise())
    assert first_status == 201
    assert duplicate_status == 409


def test_customer_auth_profile_and_checkout() -> None:
    async def exercise() -> None:
        async with httpx.AsyncClient(
            transport=httpx.ASGITransport(app=app),
            base_url="http://testserver",
        ) as client:
            registered = await client.post(
                "/api/v1/auth/customers/register",
                json={"username": "Test Customer", "identifier": "customer@example.com", "password": "test-pass"},
            )
            assert registered.status_code == 201

            login = await client.post(
                "/api/v1/auth/customers/login",
                json={"identifier": "CUSTOMER@example.com", "password": "test-pass"},
            )
            assert login.status_code == 200
            assert (await client.get("/api/v1/auth/customers/session")).status_code == 200
            assert (await client.get("/api/v1/customer/profile")).json()["profile"]["name"] == "Test Customer"

            order = await client.post(
                "/api/v1/customer/orders",
                json={
                    "items": [{"productId": 1, "quantity": 2}],
                    "fulfillment": "Pickup",
                    "payment": "Cash",
                },
            )
            assert order.status_code == 201
            assert order.json()["order"]["total"] == 90.0
            assert len((await client.get("/api/v1/customer/orders")).json()["orders"]) == 1
            assert (await client.get("/api/v1/products/1")).json()["stock_quantity"] == 8

            async with httpx.AsyncClient(
                transport=httpx.ASGITransport(app=app),
                base_url="http://testserver",
            ) as admin_client:
                admin_login = await admin_client.post(
                    "/api/v1/auth/admin/login",
                    json={"username": "test-admin", "password": "test-password"},
                )
                assert admin_login.status_code == 200
                admin_orders = await admin_client.get("/api/v1/admin/orders")
                order_code = order.json()["order"]["id"]
                assert any(record["id"] == order_code for record in admin_orders.json()["orders"])
                status_update = await admin_client.patch(
                    "/api/v1/admin/orders",
                    json={"id": order_code, "status": "Ready"},
                )
                assert status_update.status_code == 200
                order_delete = await admin_client.request(
                    "DELETE",
                    "/api/v1/admin/orders",
                    json={"id": order_code},
                )
                assert order_delete.status_code == 200
                assert (await admin_client.get("/api/v1/products/1")).json()["stock_quantity"] == 10
                order_trash = await admin_client.get("/api/v1/admin/trash")
                order_record = next(record for record in order_trash.json()["records"] if record["type"] == "order")
                order_restore = await admin_client.post(
                    "/api/v1/admin/trash",
                    json={"id": order_record["id"]},
                )
                assert order_restore.status_code == 200
                assert (await admin_client.get("/api/v1/products/1")).json()["stock_quantity"] == 8

            logout = await client.post("/api/v1/auth/customers/logout")
            assert logout.status_code == 200
            assert (await client.get("/api/v1/auth/customers/session")).status_code == 401

    asyncio.run(exercise())


def test_admin_inventory_settings_customers_and_trash() -> None:
    async def exercise() -> None:
        async with httpx.AsyncClient(
            transport=httpx.ASGITransport(app=app),
            base_url="http://testserver",
        ) as client:
            login = await client.post(
                "/api/v1/auth/admin/login",
                json={"username": "test-admin", "password": "test-password"},
            )
            assert login.status_code == 200

            stock = await client.post(
                "/api/v1/admin/inventory",
                json={"name": "Test Syrup", "quantity": "2.500", "unit": "bottles", "threshold": "1.000"},
            )
            assert stock.status_code == 201
            stock_id = stock.json()["id"]
            edited_stock = await client.patch(
                "/api/v1/admin/inventory",
                json={"id": stock_id, "name": "Test Syrup", "quantity": "3.000", "unit": "bottles", "threshold": "1.000"},
            )
            assert edited_stock.status_code == 200
            assert any(item["id"] == stock_id for item in (await client.get("/api/v1/admin/inventory")).json()["inventory"])

            settings = await client.patch(
                "/api/v1/admin/settings",
                json={"shopName": "PaTealawa Test", "phone": "123", "address": "Test", "hours": "Daily", "announcement": "Open"},
            )
            assert settings.status_code == 200
            assert (await client.get("/api/v1/store/settings")).json()["settings"]["shopName"] == "PaTealawa Test"

            customer = await client.post(
                "/api/v1/admin/customers",
                json={"name": "Managed Customer", "email": "managed@example.com", "phone": "", "password": "long-pass"},
            )
            assert customer.status_code == 201
            customer_id = customer.json()["id"]
            deleted = await client.request("DELETE", "/api/v1/admin/customers", json={"id": customer_id})
            assert deleted.status_code == 200, deleted.text
            trash = await client.get("/api/v1/admin/trash")
            assert any(row["name"] == "Managed Customer" for row in trash.json()["records"])

            delete_stock = await client.request("DELETE", "/api/v1/admin/inventory", json={"id": stock_id})
            assert delete_stock.status_code == 200
            stock_trash = await client.get("/api/v1/admin/trash")
            stock_record = next(row for row in stock_trash.json()["records"] if row["name"] == "Test Syrup")
            restored = await client.post("/api/v1/admin/trash", json={"id": stock_record["id"]})
            assert restored.status_code == 200

    asyncio.run(exercise())