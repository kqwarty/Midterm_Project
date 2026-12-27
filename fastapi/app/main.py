import logging
import hmac
import json
import re
import base64
import binascii
import secrets
import shutil
import uuid
from pathlib import Path as FileSystemPath
from datetime import datetime
from decimal import Decimal

import bcrypt
from fastapi import Depends, FastAPI, HTTPException, Path, Query, Request, Response, status
from fastapi import Body, File, Form, UploadFile
from fastapi.middleware.cors import CORSMiddleware
from fastapi.staticfiles import StaticFiles
from starlette.middleware.sessions import SessionMiddleware
from sqlalchemy import func, or_, select
from sqlalchemy.exc import IntegrityError, SQLAlchemyError
from sqlalchemy.orm import Session

from app.config import get_settings
from app.database import get_db
from app.models import (
    AccountProvider,
    AdminUser,
    CustomerAccount,
    CustomerOrder,
    DeletedRecord,
    InventoryItem,
    Product,
    StoreSettings,
    VideoUpload,
)
from app.schemas import (
    AdminRecordId,
    AdminProductWrite,
    AdminCustomerWrite,
    AdminOrderDelete,
    AdminOrderStatus,
    AdminCredentials,
    CartItemInput,
    CartSyncInput,
    CustomerCredentials,
    CustomerProfileUpdate,
    CustomerRead,
    CustomerRegistration,
    CheckoutInput,
    HealthResponse,
    InventoryWrite,
    ProductCreate,
    ProductPage,
    ProductRead,
    ProductUpdate,
    StoreSettingsWrite,
)


logger = logging.getLogger(__name__)
settings = get_settings()
app = FastAPI(title=settings.app_name, version="0.1.0")

PROJECT_ROOT = FileSystemPath(__file__).resolve().parent.parent.parent
VIDEO_DIR = PROJECT_ROOT / "storage" / "videos"
VIDEO_CHUNK_DIR = PROJECT_ROOT / "storage" / ".video_chunks"
VIDEO_DIR.mkdir(parents=True, exist_ok=True)
VIDEO_CHUNK_DIR.mkdir(parents=True, exist_ok=True)
app.mount("/media/videos", StaticFiles(directory=str(VIDEO_DIR)), name="videos")

app.add_middleware(
    SessionMiddleware,
    secret_key=settings.session_secret.get_secret_value(),
    session_cookie="patealawa_session",
    max_age=60 * 60 * 12,
    same_site="lax",
    https_only=settings.session_https_only,
)
app.add_middleware(
    CORSMiddleware,
    allow_origins=[origin.strip() for origin in settings.cors_origins.split(",") if origin.strip()],
    allow_credentials=True,
    allow_methods=["GET", "POST", "PUT", "PATCH", "DELETE", "OPTIONS"],
    allow_headers=["Content-Type"],
)


def normalize_identifier(identifier: str) -> str:
    value = identifier.strip()
    if "@" in value:
        return value.lower()
    return re.sub(r"[^\d+]", "", value)


def verify_password(password: str, stored_hash: str) -> bool:
    if len(password.encode("utf-8")) > 72:
        return False
    try:
        compatible_hash = stored_hash.replace("$2y$", "$2b$", 1)
        return bcrypt.checkpw(password.encode("utf-8"), compatible_hash.encode("ascii"))
    except (ValueError, UnicodeEncodeError):
        return False


def hash_password(password: str) -> str:
    if len(password.encode("utf-8")) > 72:
        raise ValueError("Passwords must be at most 72 UTF-8 bytes.")
    return bcrypt.hashpw(password.encode("utf-8"), bcrypt.gensalt()).decode("ascii").replace("$2b$", "$2y$", 1)


def require_admin(request: Request, db: Session) -> AdminUser:
    admin_id = request.session.get("admin_id")
    if not isinstance(admin_id, int):
        raise HTTPException(status_code=401, detail="Log in with an administrator account.")
    admin = db.get(AdminUser, admin_id)
    if admin is None or admin.role != "admin":
        request.session.clear()
        raise HTTPException(status_code=401, detail="Log in with an administrator account.")
    return admin


def require_customer(request: Request, db: Session) -> CustomerAccount:
    account_id = request.session.get("account_id")
    if not isinstance(account_id, int):
        raise HTTPException(status_code=401, detail="Log in to continue.")
    account = db.get(CustomerAccount, account_id)
    if account is None:
        request.session.clear()
        raise HTTPException(status_code=401, detail="Log in to continue.")
    return account


def current_admin(request: Request, db: Session = Depends(get_db)) -> AdminUser:
    return require_admin(request, db)


def current_customer(request: Request, db: Session = Depends(get_db)) -> CustomerAccount:
    return require_customer(request, db)


def get_product_or_404(db: Session, product_id: int) -> Product:
    try:
        product = db.get(Product, product_id)
    except SQLAlchemyError as exc:
        logger.exception("FastAPI could not retrieve product %s", product_id)
        raise HTTPException(
            status_code=503,
            detail="Products are temporarily unavailable. Check the database connection.",
        ) from exc

    if product is None:
        raise HTTPException(status_code=404, detail="Product not found.")
    return product


def admin_product_record(product: Product) -> dict[str, object]:
    return {
        "id": product.product_id,
        "sku": product.sku,
        "name": product.product_name,
        "price": float(product.price),
        "status": product.status,
        "image": product.image_path,
        "imageData": product.image_data or "",
        "group": product.menu_group,
        "type": product.offer_type,
        "quantity": product.stock_quantity,
    }


def inventory_record(item: InventoryItem) -> dict[str, object]:
    return {
        "id": item.inventory_id,
        "name": item.item_name,
        "quantity": float(item.quantity),
        "unit": item.unit,
        "threshold": float(item.reorder_level),
    }


def store_settings_record(settings_row: StoreSettings) -> dict[str, str]:
    return {
        "shopName": settings_row.shop_name,
        "phone": settings_row.phone,
        "address": settings_row.address,
        "hours": settings_row.operating_hours,
        "announcement": settings_row.announcement,
    }


def order_record(order: CustomerOrder, account: CustomerAccount) -> dict[str, object]:
    return {
        "id": order.order_code,
        "items": json.loads(order.items) if order.items else [],
        "subtotal": float(order.subtotal),
        "deliveryFee": float(order.delivery_fee),
        "total": float(order.total),
        "fulfillment": order.fulfillment,
        "payment": order.payment,
        "status": order.status,
        "customerIdentifier": account.identifier,
        "customerName": account.username,
        "customerEmail": account.email,
        "customerPhone": account.phone,
        "createdAt": int(order.created_at.timestamp() * 1000),
        "date": order.created_at.isoformat(),
    }


def apply_admin_product(product: Product, payload: AdminProductWrite) -> None:
    if payload.group not in {"Milk Tea", "Fruit Soda", "Burgers", "Combo Snack Menu"}:
        raise HTTPException(status_code=422, detail="Choose a valid menu group.")
    if payload.type not in {"regular", "special"}:
        raise HTTPException(status_code=422, detail="Choose a valid offer type.")

    product.category_id = {
        "Milk Tea": 1,
        "Fruit Soda": 2,
        "Burgers": 5,
        "Combo Snack Menu": 5,
    }[payload.group]
    product.sku = payload.sku.strip()
    product.product_name = payload.name.strip()
    product.price = payload.price
    product.status = "Available"
    product.image_path = payload.image.strip()
    product.image_data = payload.imageData or None
    product.menu_group = payload.group
    product.offer_type = payload.type
    product.stock_quantity = payload.quantity


@app.get("/", include_in_schema=False)
def root() -> dict[str, str]:
    return {"message": settings.app_name, "docs": "/docs", "health": "/health"}


@app.post("/api/v1/admin/videos/upload", tags=["admin videos"])
async def upload_admin_video_chunk(
    chunk: UploadFile = File(...),
    upload_id: str = Form(...),
    chunk_index: int = Form(...),
    total_chunks: int = Form(...),
    total_size: int = Form(...),
    filename: str = Form(...),
    mime_type: str = Form(default="application/octet-stream"),
    admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, object]:
    if total_size <= 0 or total_size > 1024 * 1024 * 1024:
        raise HTTPException(status_code=413, detail="Video size must be 1 GB or less.")
    if total_chunks < 1 or chunk_index < 0 or chunk_index >= total_chunks:
        raise HTTPException(status_code=422, detail="Invalid upload chunk range.")
    if not mime_type.startswith("video/"):
        raise HTTPException(status_code=415, detail="Only video files are allowed.")

    try:
        uuid.UUID(upload_id)
    except ValueError as exc:
        raise HTTPException(status_code=422, detail="Invalid upload ID.") from exc

    safe_name = re.sub(r"[^A-Za-z0-9._-]", "_", FileSystemPath(filename).name).strip("._")
    extension = FileSystemPath(safe_name).suffix.lower()
    if extension not in {".mp4", ".webm", ".mov", ".m4v", ".mkv", ".avi"}:
        raise HTTPException(status_code=415, detail="Unsupported video format.")
    if not safe_name:
        raise HTTPException(status_code=422, detail="A valid video filename is required.")

    temp_dir = VIDEO_CHUNK_DIR / upload_id
    temp_dir.mkdir(parents=True, exist_ok=True)
    chunk_path = temp_dir / f"{chunk_index:06d}.part"

    try:
        with chunk_path.open("wb") as target:
            shutil.copyfileobj(chunk.file, target)
    finally:
        await chunk.close()

    if chunk_index + 1 != total_chunks:
        return {"complete": False, "receivedChunks": chunk_index + 1, "totalChunks": total_chunks}

    assembled = temp_dir / "assembled.video"
    try:
        with assembled.open("wb") as target:
            for index in range(total_chunks):
                part = temp_dir / f"{index:06d}.part"
                if not part.exists():
                    raise HTTPException(status_code=409, detail="Some upload chunks are missing.")
                with part.open("rb") as source:
                    shutil.copyfileobj(source, target)

        assembled_size = assembled.stat().st_size
        if assembled_size != total_size:
            raise HTTPException(status_code=409, detail="The uploaded file size does not match.")

        stored_name = f"{uuid.uuid4().hex}{extension}"
        final_path = VIDEO_DIR / stored_name
        shutil.move(str(assembled), str(final_path))

        record = VideoUpload(
            original_name=safe_name,
            stored_name=stored_name,
            file_path=f"storage/videos/{stored_name}",
            mime_type=mime_type,
            file_size=assembled_size,
            uploaded_by=admin.user_id,
        )
        db.add(record)
        db.commit()
        db.refresh(record)
        shutil.rmtree(temp_dir, ignore_errors=True)

        return {
            "complete": True,
            "video": {
                "id": record.video_id,
                "name": record.original_name,
                "size": record.file_size,
                "mimeType": record.mime_type,
                "url": f"/media/videos/{record.stored_name}",
            },
        }
    except HTTPException:
        shutil.rmtree(temp_dir, ignore_errors=True)
        raise
    except SQLAlchemyError as exc:
        if final_path.exists():
            final_path.unlink()
        shutil.rmtree(temp_dir, ignore_errors=True)
        db.rollback()
        logger.exception("FastAPI could not save uploaded video metadata")
        raise HTTPException(status_code=503, detail="The video could not be saved.") from exc


@app.get("/api/v1/admin/videos", tags=["admin videos"])
def list_admin_videos(
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, list[dict[str, object]]]:
    records = db.scalars(select(VideoUpload).order_by(VideoUpload.created_at.desc())).all()
    return {"videos": [{
        "id": record.video_id,
        "name": record.original_name,
        "size": record.file_size,
        "mimeType": record.mime_type,
        "url": f"/media/videos/{record.stored_name}",
    } for record in records]}


@app.delete("/api/v1/admin/videos", tags=["admin videos"])
def delete_admin_video(
    payload: AdminRecordId,
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, bool]:
    record = db.get(VideoUpload, payload.id)
    if record is None:
        raise HTTPException(status_code=404, detail="Video not found.")
    file_path = PROJECT_ROOT / record.file_path
    db.delete(record)
    db.commit()
    if file_path.exists():
        file_path.unlink()
    return {"deleted": True}


@app.get("/health", response_model=HealthResponse, tags=["health"])
def health(db: Session = Depends(get_db)) -> HealthResponse:
    try:
        db.execute(select(Product.product_id).limit(0))
    except SQLAlchemyError as exc:
        logger.exception("FastAPI could not query the products table")
        raise HTTPException(
            status_code=503,
            detail="Database unavailable. Check XAMPP MySQL and the FastAPI database settings.",
        ) from exc

    return HealthResponse(status="ok", database="connected")


@app.post("/api/v1/auth/admin/login", tags=["admin authentication"])
def admin_login(
    payload: AdminCredentials,
    request: Request,
    db: Session = Depends(get_db),
) -> dict[str, dict[str, str]]:
    admin = db.scalar(select(AdminUser).where(AdminUser.username == payload.username.strip()).limit(1))
    if admin is None or admin.role != "admin":
        raise HTTPException(status_code=401, detail="The administrator username or password is incorrect.")

    valid_password = verify_password(payload.password, admin.password)
    if not valid_password and len(payload.password.encode("utf-8")) <= 72 and not admin.password.startswith(("$2", "$argon2")) and hmac.compare_digest(
        admin.password, payload.password
    ):
        admin.password = hash_password(payload.password)
        db.commit()
        valid_password = True
    if not valid_password:
        raise HTTPException(status_code=401, detail="The administrator username or password is incorrect.")

    request.session.clear()
    request.session["admin_id"] = admin.user_id
    request.session["admin_name"] = admin.full_name
    return {"admin": {"id": str(admin.user_id), "username": admin.username, "name": admin.full_name}}


@app.get("/api/v1/auth/admin/session", tags=["admin authentication"])
def admin_session(
    admin: AdminUser = Depends(current_admin),
) -> dict[str, dict[str, str]]:
    return {"admin": {"id": str(admin.user_id), "username": admin.username, "name": admin.full_name}}


@app.post("/api/v1/auth/admin/logout", tags=["admin authentication"])
def admin_logout(
    request: Request,
    _admin: AdminUser = Depends(current_admin),
) -> dict[str, bool]:
    request.session.clear()
    return {"ok": True}


@app.post("/api/v1/auth/customers/register", status_code=status.HTTP_201_CREATED, tags=["customer authentication"])
def customer_register(
    payload: CustomerRegistration,
    db: Session = Depends(get_db),
) -> dict[str, dict[str, str]]:
    username = payload.username.strip()
    identifier = normalize_identifier(payload.identifier)
    if not username or not identifier or len(payload.password) < 4 or len(payload.password.encode("utf-8")) > 72:
        raise HTTPException(status_code=422, detail="Enter a name, valid email or phone number, and password.")

    is_email = "@" in identifier and re.fullmatch(r"[^@\s]+@[^@\s]+\.[^@\s]+", identifier)
    is_phone = re.fullmatch(r"\+?\d{7,15}", identifier)
    if not is_email and not is_phone:
        raise HTTPException(status_code=422, detail="Enter a valid email or phone number.")

    account = CustomerAccount(
        username=username,
        identifier=identifier,
        email=identifier if is_email else "",
        phone=identifier if is_phone else "",
        password_hash=hash_password(payload.password),
    )
    try:
        db.add(account)
        db.commit()
    except IntegrityError as exc:
        db.rollback()
        raise HTTPException(status_code=409, detail="An account with that email or phone number already exists.") from exc
    return {"account": CustomerRead.model_validate(account).model_dump()}


@app.post("/api/v1/auth/customers/login", tags=["customer authentication"])
def customer_login(
    payload: CustomerCredentials,
    request: Request,
    db: Session = Depends(get_db),
) -> dict[str, dict[str, str]]:
    identifier = normalize_identifier(payload.identifier)
    account = db.scalar(select(CustomerAccount).where(CustomerAccount.identifier == identifier).limit(1))
    if account is None or not verify_password(payload.password, account.password_hash):
        raise HTTPException(status_code=401, detail="Email or phone number and password do not match an account.")

    request.session.clear()
    request.session["account_id"] = account.id
    request.session["account_name"] = account.username
    return {"account": CustomerRead.model_validate(account).model_dump()}


@app.get("/api/v1/auth/customers/session", tags=["customer authentication"])
def customer_session(
    account: CustomerAccount = Depends(current_customer),
) -> dict[str, dict[str, str]]:
    return {"account": CustomerRead.model_validate(account).model_dump()}


@app.post("/api/v1/auth/customers/logout", tags=["customer authentication"])
def customer_logout(
    request: Request,
    _account: CustomerAccount = Depends(current_customer),
) -> dict[str, bool]:
    request.session.clear()
    return {"ok": True}


@app.get("/api/v1/customer/profile", tags=["customer"])
def customer_profile(
    account: CustomerAccount = Depends(current_customer),
) -> dict[str, dict[str, str]]:
    return {"profile": {
        "name": account.username,
        "email": account.email,
        "phone": account.phone,
        "address": account.address,
        "profilePhoto": account.profile_photo_data or "",
    }}


@app.patch("/api/v1/customer/profile", tags=["customer"])
def update_customer_profile(
    payload: CustomerProfileUpdate,
    request: Request,
    account: CustomerAccount = Depends(current_customer),
    db: Session = Depends(get_db),
) -> dict[str, dict[str, str]]:
    name = payload.name.strip()
    email = payload.email.strip().lower()
    phone = re.sub(r"[^\d+]", "", payload.phone.strip())
    address = payload.address.strip()
    if (email and not re.fullmatch(r"[^@\s]+@[^@\s]+\.[^@\s]+", email)) or (
        phone and not re.fullmatch(r"\+?\d{7,15}", phone)
    ):
        raise HTTPException(status_code=422, detail="Enter a valid name, email, phone number, and address.")

    photo = account.profile_photo_data
    if "profilePhoto" in payload.model_fields_set:
        photo_value = payload.profilePhoto or ""
        if photo_value:
            match = re.fullmatch(r"data:image/jpeg;base64,([A-Za-z0-9+/=]+)", photo_value)
            if not match:
                raise HTTPException(status_code=422, detail="The profile photo must be a small JPEG image.")
            try:
                photo_bytes = base64.b64decode(match.group(1), validate=True)
            except binascii.Error as exc:
                raise HTTPException(status_code=422, detail="The profile photo is invalid or too large.") from exc
            if len(photo_bytes) > 200_000 or not photo_bytes.startswith(b"\xff\xd8\xff"):
                raise HTTPException(status_code=422, detail="The profile photo is invalid or too large.")
            photo = photo_value
        else:
            photo = None

    identifier = account.identifier
    if account.email and identifier == account.email:
        identifier = email or phone or identifier
    elif account.phone and identifier == account.phone:
        identifier = phone or email or identifier

    account.username = name
    account.identifier = identifier
    account.email = email
    account.phone = phone
    account.address = address
    account.profile_photo_data = photo
    request.session["account_name"] = name
    try:
        db.commit()
        db.refresh(account)
    except IntegrityError as exc:
        db.rollback()
        raise HTTPException(status_code=409, detail="That sign-in email or phone number is already in use.") from exc
    return {"profile": {
        "name": account.username,
        "email": account.email,
        "phone": account.phone,
        "address": account.address,
        "profilePhoto": account.profile_photo_data or "",
    }}


@app.get("/api/v1/admin/inventory", tags=["admin inventory"])
def admin_list_inventory(
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, list[dict[str, object]]]:
    items = db.scalars(select(InventoryItem).order_by(InventoryItem.inventory_id)).all()
    return {"inventory": [inventory_record(item) for item in items]}


@app.post("/api/v1/admin/inventory", status_code=status.HTTP_201_CREATED, tags=["admin inventory"])
def admin_create_inventory(
    payload: InventoryWrite,
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, object]:
    item = InventoryItem(
        item_name=payload.name.strip(),
        quantity=payload.quantity,
        unit=payload.unit.strip(),
        reorder_level=payload.threshold,
    )
    db.add(item)
    db.commit()
    db.refresh(item)
    return {"ok": True, "id": item.inventory_id}


@app.patch("/api/v1/admin/inventory", tags=["admin inventory"])
def admin_update_inventory(
    payload: InventoryWrite,
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, object]:
    if payload.id is None:
        raise HTTPException(status_code=422, detail="A valid inventory ID is required.")
    item = db.get(InventoryItem, payload.id)
    if item is None:
        raise HTTPException(status_code=404, detail="Inventory item not found.")
    item.item_name = payload.name.strip()
    item.quantity = payload.quantity
    item.unit = payload.unit.strip()
    item.reorder_level = payload.threshold
    db.commit()
    return {"ok": True, "id": item.inventory_id}


@app.delete("/api/v1/admin/inventory", tags=["admin inventory"])
def admin_delete_inventory(
    request: Request,
    payload: AdminRecordId = Body(...),
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, bool]:
    item = db.get(InventoryItem, payload.id)
    if item is None:
        raise HTTPException(status_code=404, detail="Inventory item not found.")
    archived = {
        "inventory_id": item.inventory_id,
        "item_name": item.item_name,
        "quantity": str(item.quantity),
        "unit": item.unit,
        "reorder_level": str(item.reorder_level),
    }
    db.add(
        DeletedRecord(
            record_type="inventory",
            record_id=item.inventory_id,
            record_data=json.dumps(archived),
            deleted_by=int(request.session["admin_id"]),
        )
    )
    db.delete(item)
    db.commit()
    return {"ok": True}


@app.get("/api/v1/store/settings", tags=["store settings"])
def public_store_settings(db: Session = Depends(get_db)) -> dict[str, dict[str, str]]:
    settings_row = db.get(StoreSettings, 1)
    if settings_row is None:
        raise HTTPException(status_code=503, detail="Store details are not available.")
    return {"settings": store_settings_record(settings_row)}


@app.get("/api/v1/admin/settings", tags=["admin settings"])
def admin_get_settings(
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, dict[str, str]]:
    settings_row = db.get(StoreSettings, 1)
    if settings_row is None:
        raise HTTPException(status_code=503, detail="Store settings are not initialized.")
    return {"settings": store_settings_record(settings_row)}


@app.patch("/api/v1/admin/settings", tags=["admin settings"])
def admin_update_settings(
    payload: StoreSettingsWrite,
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, dict[str, str]]:
    settings_row = db.get(StoreSettings, 1)
    if settings_row is None:
        raise HTTPException(status_code=503, detail="Store settings are not initialized.")
    settings_row.shop_name = payload.shopName.strip()
    settings_row.phone = payload.phone.strip()
    settings_row.address = payload.address.strip()
    settings_row.operating_hours = payload.hours.strip()
    settings_row.announcement = payload.announcement.strip()
    db.commit()
    return {"settings": store_settings_record(settings_row)}


@app.get("/api/v1/admin/customers", tags=["admin customers"])
def admin_list_customers(
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, list[dict[str, object]]]:
    accounts = db.scalars(select(CustomerAccount).order_by(CustomerAccount.created_at.desc())).all()
    providers = db.scalars(select(AccountProvider)).all()
    provider_map: dict[int, list[AccountProvider]] = {}
    for provider in providers:
        provider_map.setdefault(provider.account_id, []).append(provider)
    customers = []
    for account in accounts:
        account_providers = provider_map.get(account.id, [])
        customers.append({
            "id": account.id,
            "name": account.username,
            "identifier": account.identifier,
            "email": account.email,
            "phone": account.phone,
            "createdAt": int(account.created_at.timestamp() * 1000),
            "providers": sorted({provider.provider for provider in account_providers}),
            "lastLoginAt": max(
                (int(provider.last_login_at.timestamp() * 1000) for provider in account_providers),
                default=None,
            ),
        })
    return {"customers": customers}


@app.post("/api/v1/admin/customers", status_code=status.HTTP_201_CREATED, tags=["admin customers"])
def admin_create_customer(
    payload: AdminCustomerWrite,
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, object]:
    name = payload.name.strip()
    email = payload.email.strip().lower()
    phone = re.sub(r"[^\d+]", "", payload.phone.strip())
    if not payload.password or len(payload.password) < 8 or len(payload.password.encode("utf-8")) > 72:
        raise HTTPException(status_code=422, detail="A password of at least 8 characters is required.")
    if (email and not re.fullmatch(r"[^@\s]+@[^@\s]+\.[^@\s]+", email)) or (
        phone and not re.fullmatch(r"\+?\d{7,15}", phone)
    ) or not (email or phone):
        raise HTTPException(status_code=422, detail="Enter a valid email or phone number.")
    account = CustomerAccount(
        username=name,
        identifier=email or phone,
        email=email,
        phone=phone,
        password_hash=hash_password(payload.password),
    )
    db.add(account)
    try:
        db.commit()
        db.refresh(account)
    except IntegrityError as exc:
        db.rollback()
        raise HTTPException(status_code=409, detail="That email or phone number is already assigned to another customer.") from exc
    return {"ok": True, "id": account.id}


@app.patch("/api/v1/admin/customers", tags=["admin customers"])
def admin_update_customer(
    payload: AdminCustomerWrite,
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, object]:
    if payload.id is None:
        raise HTTPException(status_code=422, detail="A valid customer ID is required.")
    account = db.get(CustomerAccount, payload.id)
    if account is None:
        raise HTTPException(status_code=404, detail="Customer not found.")
    email = payload.email.strip().lower()
    phone = re.sub(r"[^\d+]", "", payload.phone.strip())
    if (email and not re.fullmatch(r"[^@\s]+@[^@\s]+\.[^@\s]+", email)) or (
        phone and not re.fullmatch(r"\+?\d{7,15}", phone)
    ) or not (email or phone):
        raise HTTPException(status_code=422, detail="Enter a valid email or phone number.")
    if payload.password and (len(payload.password) < 8 or len(payload.password.encode("utf-8")) > 72):
        raise HTTPException(status_code=422, detail="Password must contain at least 8 characters.")
    account.username = payload.name.strip()
    account.identifier = email or phone
    account.email = email
    account.phone = phone
    if payload.password:
        account.password_hash = hash_password(payload.password)
    try:
        db.commit()
    except IntegrityError as exc:
        db.rollback()
        raise HTTPException(status_code=409, detail="That email or phone number is already assigned to another customer.") from exc
    return {"ok": True, "id": account.id}


@app.delete("/api/v1/admin/customers", tags=["admin customers"])
def admin_delete_customer(
    request: Request,
    payload: AdminRecordId = Body(...),
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, bool]:
    account = db.get(CustomerAccount, payload.id)
    if account is None:
        raise HTTPException(status_code=404, detail="Customer not found.")
    if db.scalar(select(CustomerOrder.id).where(CustomerOrder.account_id == account.id).limit(1)):
        raise HTTPException(status_code=409, detail="This customer has order history and cannot be deleted.")
    providers = db.scalars(select(AccountProvider).where(AccountProvider.account_id == account.id)).all()
    archived_account = {
        "id": account.id,
        "username": account.username,
        "identifier": account.identifier,
        "email": account.email,
        "phone": account.phone,
        "address": account.address,
        "profile_photo_data": account.profile_photo_data,
        "password_hash": account.password_hash,
        "created_at": account.created_at.isoformat(),
    }
    archived_providers = [
        {
            "id": item.id,
            "account_id": item.account_id,
            "provider": item.provider,
            "provider_subject": item.provider_subject,
            "provider_email": item.provider_email,
        }
        for item in providers
    ]
    db.add(DeletedRecord(
        record_type="customer",
        record_id=account.id,
        record_data=json.dumps({"account": archived_account, "providers": archived_providers}),
        deleted_by=int(request.session["admin_id"]),
    ))
    for provider in providers:
        db.delete(provider)
    db.delete(account)
    db.commit()
    return {"ok": True}


@app.get("/api/v1/customer/orders", tags=["customer orders"])
def customer_orders(
    account: CustomerAccount = Depends(current_customer),
    db: Session = Depends(get_db),
) -> dict[str, list[dict[str, object]]]:
    orders = db.scalars(
        select(CustomerOrder)
        .where(CustomerOrder.account_id == account.id)
        .order_by(CustomerOrder.created_at.desc())
    ).all()
    return {"orders": [order_record(order, account) for order in orders]}


@app.post("/api/v1/customer/orders", status_code=status.HTTP_201_CREATED, tags=["customer orders"])
def create_customer_order(
    payload: CheckoutInput,
    account: CustomerAccount = Depends(current_customer),
    request: Request = None,
    db: Session = Depends(get_db),
) -> dict[str, dict[str, object]]:
    if payload.fulfillment not in {"Pickup", "Delivery"} or payload.payment not in {"Cash", "GCash"}:
        raise HTTPException(status_code=422, detail="The order details are invalid.")

    quantities: dict[int, int] = {}
    for item in payload.items:
        quantities[item.productId] = quantities.get(item.productId, 0) + item.quantity
        has_customization = bool(item.size or item.sugar or item.ice)
        if has_customization and (
            item.size not in {"Small", "Medium", "Large"}
            or item.sugar not in {"0%", "25%", "50%", "75%", "100%"}
            or item.ice not in {"Less Ice", "Regular Ice", "No Ice"}
        ):
            raise HTTPException(status_code=422, detail="The drink customization is invalid.")

    products = db.scalars(
        select(Product)
        .where(Product.product_id.in_(sorted(quantities)))
        .order_by(Product.product_id)
        .with_for_update()
    ).all()
    product_map = {product.product_id: product for product in products}
    if len(product_map) != len(quantities):
        raise HTTPException(status_code=409, detail="A menu item in your cart no longer exists. Refresh the menu and try again.")
    for product_id, quantity in quantities.items():
        product = product_map[product_id]
        if product.status != "Available" or product.stock_quantity < quantity:
            raise HTTPException(
                status_code=409,
                detail=f"{product.product_name} does not have enough stock. Please update your cart.",
            )

    order_items = []
    subtotal = Decimal("0.00")
    for item in payload.items:
        product = product_map[item.productId]
        unit_price = Decimal(product.price)
        if item.size:
            if product.menu_group != "Milk Tea" or product.offer_type != "regular":
                raise HTTPException(status_code=422, detail="Only regular milk tea items can use drink customizations.")
            unit_price += {"Small": Decimal("-5.00"), "Medium": Decimal("0.00"), "Large": Decimal("10.00")}[item.size]
            if unit_price <= 0:
                raise HTTPException(status_code=422, detail="This drink price cannot support the selected size.")
        subtotal += unit_price * item.quantity
        order_item: dict[str, object] = {
            "id": product.product_id,
            "productId": product.product_id,
            "name": product.product_name,
            "price": float(unit_price),
            "quantity": item.quantity,
            "image": product.image_path,
            "imageData": product.image_data or "",
        }
        if item.size:
            order_item.update({"size": item.size, "sugar": item.sugar, "ice": item.ice})
        order_items.append(order_item)

    delivery_fee = Decimal("30.00") if payload.fulfillment == "Delivery" else Decimal("0.00")
    order = CustomerOrder(
        order_code="PT-" + secrets.token_hex(5).upper(),
        account_id=account.id,
        items=json.dumps(order_items, ensure_ascii=False),
        subtotal=subtotal,
        delivery_fee=delivery_fee,
        total=subtotal + delivery_fee,
        fulfillment=payload.fulfillment,
        payment=payload.payment,
        status="Pending",
    )
    for product_id, quantity in quantities.items():
        product_map[product_id].stock_quantity -= quantity
    db.add(order)
    try:
        db.commit()
        db.refresh(order)
    except SQLAlchemyError as exc:
        db.rollback()
        logger.exception("FastAPI could not complete customer checkout")
        raise HTTPException(status_code=503, detail="The order could not be saved. Please try again.") from exc

    if request is not None:
        request.session["cart"] = []
    return {"order": order_record(order, account)}


@app.get("/api/v1/admin/orders", tags=["admin orders"])
def admin_list_orders(
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, list[dict[str, object]]]:
    orders = db.scalars(select(CustomerOrder).order_by(CustomerOrder.created_at.desc())).all()
    accounts = {account.id: account for account in db.scalars(select(CustomerAccount)).all()}
    return {
        "orders": [order_record(order, accounts[order.account_id]) for order in orders if order.account_id in accounts]
    }


@app.patch("/api/v1/admin/orders", tags=["admin orders"])
def admin_update_order(
    payload: AdminOrderStatus,
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, object]:
    if payload.status not in {"Pending", "Preparing", "Ready", "Completed"}:
        raise HTTPException(status_code=422, detail="The order status update is invalid.")
    order = db.scalar(select(CustomerOrder).where(CustomerOrder.order_code == payload.id))
    if order is None:
        raise HTTPException(status_code=404, detail="Order not found.")
    order.status = payload.status
    db.commit()
    return {"ok": True, "id": order.order_code, "status": order.status}


@app.delete("/api/v1/admin/orders", tags=["admin orders"])
def admin_delete_order(
    request: Request,
    payload: AdminOrderDelete = Body(...),
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, object]:
    order = db.scalar(select(CustomerOrder).where(CustomerOrder.order_code == payload.id))
    if order is None:
        raise HTTPException(status_code=404, detail="Order not found.")
    try:
        order_items = json.loads(order.items)
    except json.JSONDecodeError as exc:
        raise HTTPException(status_code=409, detail="The order items could not be read, so this order was not deleted.") from exc
    if not isinstance(order_items, list):
        raise HTTPException(status_code=409, detail="The order items could not be read, so this order was not deleted.")

    archived = {
        "id": order.id,
        "order_code": order.order_code,
        "account_id": order.account_id,
        "items": order.items,
        "subtotal": str(order.subtotal),
        "delivery_fee": str(order.delivery_fee),
        "total": str(order.total),
        "fulfillment": order.fulfillment,
        "payment": order.payment,
        "status": order.status,
        "created_at": order.created_at.isoformat(),
    }
    for item in order_items:
        if not isinstance(item, dict):
            raise HTTPException(status_code=409, detail="An order item is invalid; this order was not deleted.")
        product_id = item.get("productId", item.get("id"))
        quantity = item.get("quantity")
        if not isinstance(product_id, int) or product_id < 1 or not isinstance(quantity, int) or quantity < 1:
            raise HTTPException(status_code=409, detail="An order item has no valid product reference; this order was not deleted.")
        product = db.get(Product, product_id)
        if product is not None:
            product.stock_quantity = min(4_294_967_295, product.stock_quantity + quantity)

    db.add(DeletedRecord(
        record_type="order",
        record_id=order.id,
        record_data=json.dumps(archived),
        deleted_by=int(request.session["admin_id"]),
    ))
    db.delete(order)
    db.commit()
    return {"ok": True, "id": payload.id}


@app.get("/api/v1/cart", tags=["cart"])
def get_cart(request: Request) -> dict[str, list[dict[str, int]]]:
    items = request.session.get("cart", [])
    return {"items": items if isinstance(items, list) else []}


@app.post("/api/v1/cart", tags=["cart"])
def update_cart(
    payload: CartSyncInput | CartItemInput,
    request: Request,
    action: str = Query(default="add"),
) -> dict[str, list[dict[str, int]]]:
    current = request.session.get("cart", [])
    cart = {
        str(item.get("productId")): {
            "productId": int(item.get("productId", 0)),
            "quantity": int(item.get("quantity", 0)),
        }
        for item in current
        if isinstance(item, dict) and int(item.get("productId", 0)) > 0
    } if isinstance(current, list) else {}

    if action == "sync" and isinstance(payload, CartSyncInput):
        cart = {}
        for item in payload.items:
            key = str(item.productId)
            cart[key] = {
                "productId": item.productId,
                "quantity": min(99, cart.get(key, {}).get("quantity", 0) + item.quantity),
            }
    elif isinstance(payload, CartItemInput):
        key = str(payload.productId)
        if action == "remove":
            cart.pop(key, None)
        elif action == "update":
            cart[key] = {"productId": payload.productId, "quantity": payload.quantity}
        elif action == "add":
            cart[key] = {
                "productId": payload.productId,
                "quantity": min(99, cart.get(key, {}).get("quantity", 0) + payload.quantity),
            }
        else:
            raise HTTPException(status_code=400, detail="Unknown cart action.")
    else:
        raise HTTPException(status_code=422, detail="The cart contents are invalid.")

    request.session["cart"] = list(cart.values())
    return {"items": request.session["cart"]}


@app.patch("/api/v1/cart", tags=["cart"])
def patch_cart(
    payload: CartItemInput,
    request: Request,
    action: str = Query(default="update"),
) -> dict[str, list[dict[str, int]]]:
    return update_cart(payload, request, action)


@app.delete("/api/v1/cart", tags=["cart"])
def remove_cart_item(
    payload: CartItemInput,
    request: Request,
    action: str = Query(default="remove"),
) -> dict[str, list[dict[str, int]]]:
    return update_cart(payload, request, action)


@app.get("/api/v1/admin/trash", tags=["admin recycle bin"])
def admin_list_trash(
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, list[dict[str, object]]]:
    records = db.scalars(select(DeletedRecord).order_by(DeletedRecord.deleted_at.desc(), DeletedRecord.id.desc())).all()
    items = []
    for record in records:
        try:
            data = json.loads(record.record_data)
        except json.JSONDecodeError:
            data = {}
        name = (
            data.get("product_name")
            or data.get("item_name")
            or (data.get("account") or {}).get("username")
            or data.get("order_code")
            or "Deleted record"
        )
        items.append({
            "id": record.id,
            "type": record.record_type,
            "recordId": record.record_id,
            "name": name,
            "deletedAt": record.deleted_at.isoformat(),
        })
    return {"records": items}


@app.post("/api/v1/admin/trash", tags=["admin recycle bin"])
def admin_restore_trash(
    payload: AdminRecordId,
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, bool]:
    archive = db.get(DeletedRecord, payload.id)
    if archive is None:
        raise HTTPException(status_code=404, detail="Recycle bin record not found.")
    try:
        data = json.loads(archive.record_data)
        if archive.record_type == "product":
            product_fields = {column.key for column in Product.__table__.columns}
            db.add(Product(**{key: value for key, value in data.items() if key in product_fields}))
        elif archive.record_type == "inventory":
            db.add(InventoryItem(**data))
        elif archive.record_type == "customer":
            account_data = data["account"]
            account_data["created_at"] = datetime.fromisoformat(account_data["created_at"])
            db.add(CustomerAccount(**account_data))
            for provider_data in data.get("providers", []):
                for field in ("created_at", "last_login_at"):
                    if isinstance(provider_data.get(field), str):
                        provider_data[field] = datetime.fromisoformat(provider_data[field])
                db.add(AccountProvider(**provider_data))
        elif archive.record_type == "order":
            order_data = data
            order_data["created_at"] = datetime.fromisoformat(order_data["created_at"])
            order_items = json.loads(order_data["items"])
            for item in order_items:
                if not isinstance(item, dict):
                    raise ValueError("The saved order contains an invalid item.")
                product_id = item.get("productId", item.get("id"))
                quantity = item.get("quantity")
                if not isinstance(product_id, int) or product_id < 1 or not isinstance(quantity, int) or quantity < 1:
                    raise ValueError("The saved order contains an invalid product quantity.")
                product = db.get(Product, product_id)
                if product is not None:
                    if product.stock_quantity < quantity:
                        raise ValueError("There is not enough product stock to restore this order.")
                    product.stock_quantity -= quantity
            db.add(CustomerOrder(**order_data))
        else:
            raise ValueError("This record type cannot be restored.")
        db.delete(archive)
        db.commit()
    except IntegrityError as exc:
        db.rollback()
        raise HTTPException(
            status_code=409,
            detail="This record conflicts with existing data. The archived copy is still available.",
        ) from exc
    except (KeyError, TypeError, ValueError, json.JSONDecodeError) as exc:
        db.rollback()
        raise HTTPException(status_code=409, detail=str(exc) or "The saved record is invalid.") from exc
    return {"ok": True}


@app.get("/api/v1/products", response_model=ProductPage, tags=["products"])
def list_products(
    offset: int = Query(default=0, ge=0),
    limit: int = Query(default=50, ge=1, le=100),
    search: str | None = Query(default=None, min_length=1, max_length=100),
    category_id: int | None = Query(default=None, ge=1),
    menu_group: str | None = Query(default=None, max_length=50),
    status: str | None = Query(default=None, max_length=20),
    db: Session = Depends(get_db),
) -> ProductPage:
    filters = []
    if search and search.strip():
        pattern = f"%{search.strip()}%"
        filters.append(or_(Product.product_name.like(pattern), Product.sku.like(pattern)))
    if category_id is not None:
        filters.append(Product.category_id == category_id)
    if menu_group:
        filters.append(Product.menu_group == menu_group)
    if status:
        filters.append(Product.status == status)

    try:
        total = db.scalar(select(func.count()).select_from(Product).where(*filters)) or 0
        products = db.scalars(
            select(Product)
            .where(*filters)
            .order_by(Product.product_name, Product.product_id)
            .offset(offset)
            .limit(limit)
        ).all()
    except SQLAlchemyError as exc:
        logger.exception("FastAPI could not list products")
        raise HTTPException(
            status_code=503,
            detail="Products are temporarily unavailable. Check the database connection.",
        ) from exc

    return ProductPage(total=total, offset=offset, limit=limit, items=products)


@app.get("/api/v1/menu/products", tags=["products"])
def menu_products(db: Session = Depends(get_db)) -> dict[str, list[dict[str, object]]]:
    products = db.scalars(select(Product).order_by(Product.product_name, Product.product_id)).all()
    return {"products": [admin_product_record(product) for product in products]}


@app.get("/api/v1/admin/products", tags=["admin products"])
def admin_list_products(
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, list[dict[str, object]]]:
    products = db.scalars(
        select(Product)
        .where(Product.menu_group != "Legacy")
        .order_by(Product.product_id)
    ).all()
    return {"products": [admin_product_record(product) for product in products]}


@app.post("/api/v1/admin/products", status_code=status.HTTP_201_CREATED, tags=["admin products"])
def admin_create_product(
    payload: AdminProductWrite,
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, dict[str, object]]:
    product = Product(
        category_id=1,
        sku="",
        product_name="",
        price=payload.price,
        status="Available",
        image_path="MILKTEA.jpg",
        image_data=None,
        menu_group=payload.group,
        offer_type=payload.type,
        stock_quantity=payload.quantity,
    )
    apply_admin_product(product, payload)
    db.add(product)
    try:
        db.commit()
        db.refresh(product)
    except IntegrityError as exc:
        db.rollback()
        raise HTTPException(status_code=409, detail="That product code is already in use.") from exc
    return {"product": admin_product_record(product)}


@app.patch("/api/v1/admin/products", tags=["admin products"])
def admin_update_product(
    payload: AdminProductWrite,
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, dict[str, object]]:
    if payload.id is None:
        raise HTTPException(status_code=422, detail="A valid product ID is required.")
    product = get_product_or_404(db, payload.id)
    apply_admin_product(product, payload)
    try:
        db.commit()
        db.refresh(product)
    except IntegrityError as exc:
        db.rollback()
        raise HTTPException(status_code=409, detail="That product code is already in use.") from exc
    return {"product": admin_product_record(product)}


@app.delete("/api/v1/admin/products", tags=["admin products"])
def admin_delete_product(
    request: Request,
    payload: AdminRecordId = Body(...),
    _admin: AdminUser = Depends(current_admin),
    db: Session = Depends(get_db),
) -> dict[str, bool]:
    product = get_product_or_404(db, payload.id)
    archived = {
        "product_id": product.product_id,
        "category_id": product.category_id,
        "sku": product.sku,
        "product_name": product.product_name,
        "price": str(product.price),
        "status": product.status,
        "image_path": product.image_path,
        "image_data": product.image_data,
        "menu_group": product.menu_group,
        "offer_type": product.offer_type,
        "stock_quantity": product.stock_quantity,
    }
    db.add(
        DeletedRecord(
            record_type="product",
            record_id=product.product_id,
            record_data=json.dumps(archived, ensure_ascii=False),
            deleted_by=int(request.session["admin_id"]),
        )
    )
    try:
        db.delete(product)
        db.commit()
    except IntegrityError as exc:
        db.rollback()
        raise HTTPException(
            status_code=409,
            detail="This product is used by existing orders and cannot be deleted. Set its stock to 0 instead.",
        ) from exc
    return {"ok": True}


@app.get("/api/v1/products/{product_id}", response_model=ProductRead, tags=["products"])
def get_product(
    product_id: int = Path(ge=1),
    db: Session = Depends(get_db),
) -> Product:
    return get_product_or_404(db, product_id)


@app.post(
    "/api/v1/products",
    response_model=ProductRead,
    status_code=status.HTTP_201_CREATED,
    tags=["products"],
)
def create_product(
    payload: ProductCreate,
    db: Session = Depends(get_db),
    _admin: AdminUser = Depends(current_admin),
) -> Product:
    product = Product(**payload.model_dump())
    try:
        db.add(product)
        db.commit()
        db.refresh(product)
    except IntegrityError as exc:
        db.rollback()
        raise HTTPException(
            status_code=409,
            detail="Product conflicts with an existing SKU or category.",
        ) from exc
    except SQLAlchemyError as exc:
        db.rollback()
        logger.exception("FastAPI could not create product")
        raise HTTPException(status_code=503, detail="Products are temporarily unavailable.") from exc
    return product


@app.put("/api/v1/products/{product_id}", response_model=ProductRead, tags=["products"])
def replace_product(
    payload: ProductCreate,
    product_id: int = Path(ge=1),
    db: Session = Depends(get_db),
    _admin: AdminUser = Depends(current_admin),
) -> Product:
    product = get_product_or_404(db, product_id)

    for field, value in payload.model_dump().items():
        setattr(product, field, value)
    try:
        db.commit()
        db.refresh(product)
    except IntegrityError as exc:
        db.rollback()
        raise HTTPException(
            status_code=409,
            detail="Product conflicts with an existing SKU or category.",
        ) from exc
    except SQLAlchemyError as exc:
        db.rollback()
        logger.exception("FastAPI could not replace product %s", product_id)
        raise HTTPException(status_code=503, detail="Products are temporarily unavailable.") from exc
    return product


@app.patch("/api/v1/products/{product_id}", response_model=ProductRead, tags=["products"])
def update_product(
    payload: ProductUpdate,
    product_id: int = Path(ge=1),
    db: Session = Depends(get_db),
    _admin: AdminUser = Depends(current_admin),
) -> Product:
    product = get_product_or_404(db, product_id)

    for field, value in payload.model_dump(exclude_unset=True).items():
        setattr(product, field, value)
    try:
        db.commit()
        db.refresh(product)
    except IntegrityError as exc:
        db.rollback()
        raise HTTPException(
            status_code=409,
            detail="Product conflicts with an existing SKU or category.",
        ) from exc
    except SQLAlchemyError as exc:
        db.rollback()
        logger.exception("FastAPI could not update product %s", product_id)
        raise HTTPException(status_code=503, detail="Products are temporarily unavailable.") from exc
    return product


@app.delete(
    "/api/v1/products/{product_id}",
    status_code=status.HTTP_204_NO_CONTENT,
    tags=["products"],
)
def delete_product(
    request: Request,
    product_id: int = Path(ge=1),
    db: Session = Depends(get_db),
    _admin: AdminUser = Depends(current_admin),
) -> Response:
    product = get_product_or_404(db, product_id)

    archived = {
        "product_id": product.product_id,
        "category_id": product.category_id,
        "sku": product.sku,
        "product_name": product.product_name,
        "price": str(product.price),
        "status": product.status,
        "image_path": product.image_path,
        "image_data": product.image_data,
        "menu_group": product.menu_group,
        "offer_type": product.offer_type,
        "stock_quantity": product.stock_quantity,
    }
    db.add(DeletedRecord(
        record_type="product",
        record_id=product.product_id,
        record_data=json.dumps(archived, ensure_ascii=False),
        deleted_by=int(request.session["admin_id"]),
    ))
    try:
        db.delete(product)
        db.commit()
    except IntegrityError as exc:
        db.rollback()
        raise HTTPException(status_code=409, detail="Product cannot be deleted while referenced.") from exc
    except SQLAlchemyError as exc:
        db.rollback()
        logger.exception("FastAPI could not delete product %s", product_id)
        raise HTTPException(status_code=503, detail="Products are temporarily unavailable.") from exc
    return Response(status_code=status.HTTP_204_NO_CONTENT)