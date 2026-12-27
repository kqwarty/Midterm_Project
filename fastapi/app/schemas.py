from decimal import Decimal

from pydantic import BaseModel, ConfigDict, Field, model_validator


class HealthResponse(BaseModel):
    status: str
    database: str


class AdminCredentials(BaseModel):
    username: str = Field(min_length=1, max_length=100)
    password: str = Field(min_length=1, max_length=255)


class CustomerCredentials(BaseModel):
    identifier: str = Field(min_length=1, max_length=255)
    password: str = Field(min_length=1, max_length=255)


class CustomerRegistration(CustomerCredentials):
    username: str = Field(min_length=1, max_length=100)


class CustomerRead(BaseModel):
    model_config = ConfigDict(from_attributes=True)

    username: str
    identifier: str
    email: str
    phone: str


class CustomerProfileUpdate(BaseModel):
    model_config = ConfigDict(extra="forbid")

    name: str = Field(min_length=1, max_length=100)
    email: str = Field(default="", max_length=255)
    phone: str = Field(default="", max_length=20)
    address: str = Field(default="", max_length=255)
    profilePhoto: str | None = Field(default=None, max_length=300_000)


class InventoryWrite(BaseModel):
    id: int | None = Field(default=None, ge=1)
    name: str = Field(min_length=1, max_length=100)
    quantity: Decimal = Field(ge=0, max_digits=12, decimal_places=3)
    unit: str = Field(min_length=1, max_length=20)
    threshold: Decimal = Field(ge=0, max_digits=12, decimal_places=3)


class InventoryRead(BaseModel):
    id: int
    name: str
    quantity: Decimal
    unit: str
    threshold: Decimal


class StoreSettingsWrite(BaseModel):
    model_config = ConfigDict(extra="forbid")

    shopName: str = Field(min_length=1, max_length=100)
    phone: str = Field(default="", max_length=50)
    address: str = Field(default="", max_length=255)
    hours: str = Field(default="", max_length=255)
    announcement: str = Field(default="", max_length=5000)


class AdminCustomerWrite(BaseModel):
    id: int | None = Field(default=None, ge=1)
    name: str = Field(min_length=1, max_length=100)
    email: str = Field(default="", max_length=255)
    phone: str = Field(default="", max_length=20)
    password: str = Field(default="", max_length=72)


class OrderItemInput(BaseModel):
    productId: int = Field(ge=1)
    quantity: int = Field(ge=1, le=99)
    size: str = ""
    sugar: str = ""
    ice: str = ""


class CheckoutInput(BaseModel):
    items: list[OrderItemInput] = Field(min_length=1, max_length=100)
    fulfillment: str
    payment: str


class AdminOrderStatus(BaseModel):
    id: str = Field(min_length=1, max_length=32)
    status: str


class AdminOrderDelete(BaseModel):
    id: str = Field(min_length=1, max_length=32)


class AdminRecordId(BaseModel):
    id: int = Field(ge=1)


class CartItemInput(BaseModel):
    productId: int = Field(ge=1)
    quantity: int = Field(default=1, ge=1, le=99)


class CartSyncInput(BaseModel):
    items: list[CartItemInput] = Field(max_length=100)


class ProductRead(BaseModel):
    model_config = ConfigDict(from_attributes=True)

    product_id: int
    category_id: int
    sku: str
    product_name: str
    price: Decimal
    status: str
    image_path: str
    menu_group: str
    offer_type: str
    stock_quantity: int


class ProductCreate(BaseModel):
    model_config = ConfigDict(extra="forbid")

    category_id: int = Field(ge=1, le=4_294_967_295)
    sku: str = Field(min_length=1, max_length=32)
    product_name: str = Field(min_length=1, max_length=100)
    price: Decimal = Field(ge=0, max_digits=10, decimal_places=2)
    status: str = Field(default="Available", max_length=20)
    image_path: str = Field(default="MILKTEA.jpg", max_length=255)
    menu_group: str = Field(min_length=1, max_length=50)
    offer_type: str = Field(default="regular", max_length=20)
    stock_quantity: int = Field(default=0, ge=0, le=4_294_967_295)


class ProductUpdate(BaseModel):
    model_config = ConfigDict(extra="forbid")

    category_id: int | None = Field(default=None, ge=1, le=4_294_967_295)
    sku: str | None = Field(default=None, min_length=1, max_length=32)
    product_name: str | None = Field(default=None, min_length=1, max_length=100)
    price: Decimal | None = Field(default=None, ge=0, max_digits=10, decimal_places=2)
    status: str | None = Field(default=None, max_length=20)
    image_path: str | None = Field(default=None, max_length=255)
    menu_group: str | None = Field(default=None, min_length=1, max_length=50)
    offer_type: str | None = Field(default=None, max_length=20)
    stock_quantity: int | None = Field(default=None, ge=0, le=4_294_967_295)

    @model_validator(mode="after")
    def require_changes(self) -> "ProductUpdate":
        if not self.model_fields_set:
            raise ValueError("At least one product field must be provided.")
        if any(getattr(self, field) is None for field in self.model_fields_set):
            raise ValueError("Product fields cannot be null.")
        return self


class AdminProductWrite(BaseModel):
    id: int | None = Field(default=None, ge=1)
    sku: str = Field(min_length=1, max_length=32)
    name: str = Field(min_length=1, max_length=100)
    price: Decimal = Field(gt=0, le=100_000, max_digits=10, decimal_places=2)
    group: str = Field(min_length=1, max_length=50)
    type: str = Field(default="regular", max_length=20)
    image: str = Field(default="MILKTEA.jpg", min_length=1, max_length=255)
    imageData: str = Field(default="", max_length=1_400_000)
    quantity: int = Field(ge=0, le=4_294_967_295)


class ProductPage(BaseModel):
    total: int
    offset: int
    limit: int
    items: list[ProductRead]