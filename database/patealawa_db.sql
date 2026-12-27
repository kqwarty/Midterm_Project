CREATE TABLE IF NOT EXISTS categories (
    category_id INT UNSIGNED NOT NULL,
    category_name VARCHAR(100) NOT NULL,
    PRIMARY KEY (category_id),
    UNIQUE KEY uq_categories_name (category_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO categories (category_id, category_name) VALUES
    (1, 'Milk Tea'),
    (2, 'Fruit Soda'),
    (5, 'Burgers and Combo');

CREATE TABLE IF NOT EXISTS products (
    product_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id INT UNSIGNED NOT NULL,
    product_name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Available',
    sku VARCHAR(32) NOT NULL,
    image_path VARCHAR(255) NOT NULL DEFAULT 'MILKTEA.jpg',
    image_data LONGTEXT NULL,
    menu_group VARCHAR(50) NOT NULL,
    offer_type VARCHAR(20) NOT NULL DEFAULT 'regular',
    stock_quantity INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (product_id),
    UNIQUE KEY uq_products_sku (sku),
    KEY idx_products_menu_group (menu_group, offer_type),
    CONSTRAINT fk_products_category
        FOREIGN KEY (category_id) REFERENCES categories (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE products
    ADD COLUMN IF NOT EXISTS sku VARCHAR(32) NOT NULL DEFAULT '' AFTER product_name,
    ADD COLUMN IF NOT EXISTS image_path VARCHAR(255) NOT NULL DEFAULT 'MILKTEA.jpg',
    ADD COLUMN IF NOT EXISTS image_data LONGTEXT NULL,
    ADD COLUMN IF NOT EXISTS menu_group VARCHAR(50) NOT NULL DEFAULT 'Legacy',
    ADD COLUMN IF NOT EXISTS offer_type VARCHAR(20) NOT NULL DEFAULT 'regular',
    ADD COLUMN IF NOT EXISTS stock_quantity INT UNSIGNED NOT NULL DEFAULT 0;

UPDATE products
SET sku = CONCAT('LEGACY-', product_id)
WHERE sku = '';

ALTER TABLE products
    ADD UNIQUE INDEX IF NOT EXISTS uq_products_sku (sku),
    ADD INDEX IF NOT EXISTS idx_products_menu_group (menu_group, offer_type);

CREATE TABLE IF NOT EXISTS inventory (
    inventory_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    item_name VARCHAR(100) NOT NULL,
    quantity DECIMAL(12,3) NOT NULL DEFAULT 0,
    unit VARCHAR(20) NOT NULL,
    reorder_level DECIMAL(12,3) NOT NULL DEFAULT 0,
    PRIMARY KEY (inventory_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS store_settings (
    setting_id TINYINT UNSIGNED NOT NULL,
    shop_name VARCHAR(100) NOT NULL DEFAULT 'PaTealawa',
    phone VARCHAR(50) NOT NULL DEFAULT '',
    address VARCHAR(255) NOT NULL DEFAULT '',
    operating_hours VARCHAR(255) NOT NULL DEFAULT '',
    announcement TEXT NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (setting_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO store_settings (setting_id, shop_name, phone, address, operating_hours, announcement)
VALUES (1, 'PaTealawa', '0912324123', 'Del Carmen, San Jose Purok 5', '8:00 AM - 10:00 PM daily', '')
ON DUPLICATE KEY UPDATE setting_id = VALUES(setting_id);

INSERT INTO inventory (item_name, quantity, unit, reorder_level)
SELECT 'Brown Sugar Syrup', 8, 'bottles', 8
WHERE NOT EXISTS (SELECT 1 FROM inventory WHERE item_name = 'Brown Sugar Syrup');

INSERT INTO inventory (item_name, quantity, unit, reorder_level)
SELECT 'Cups & Lids (Large/Small/Medium)', 200, 'pcs', 200
WHERE NOT EXISTS (SELECT 1 FROM inventory WHERE item_name = 'Cups & Lids (Large/Small/Medium)');

INSERT INTO inventory (item_name, quantity, unit, reorder_level)
SELECT 'Fresh Milk', 12, 'L', 12
WHERE NOT EXISTS (SELECT 1 FROM inventory WHERE item_name = 'Fresh Milk');

INSERT INTO inventory (item_name, quantity, unit, reorder_level)
SELECT 'Non-dairy Creamer', 10, 'kg', 10
WHERE NOT EXISTS (SELECT 1 FROM inventory WHERE item_name = 'Non-dairy Creamer');

INSERT INTO inventory (item_name, quantity, unit, reorder_level)
SELECT 'Straws', 100, 'pcs', 100
WHERE NOT EXISTS (SELECT 1 FROM inventory WHERE item_name = 'Straws');

INSERT INTO inventory (item_name, quantity, unit, reorder_level)
SELECT 'Tapioca Pearls (Black)', 10, 'kg', 10
WHERE NOT EXISTS (SELECT 1 FROM inventory WHERE item_name = 'Tapioca Pearls (Black)');

CREATE TABLE IF NOT EXISTS users (
    user_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(30) NOT NULL DEFAULT 'admin',
    full_name VARCHAR(150) NOT NULL,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS accounts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(100) NOT NULL,
    identifier VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL DEFAULT '',
    phone VARCHAR(20) NOT NULL DEFAULT '',
    address VARCHAR(255) NOT NULL DEFAULT '',
    profile_photo_data LONGTEXT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_accounts_identifier (identifier),
    KEY idx_accounts_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS account_providers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    account_id INT UNSIGNED NOT NULL,
    provider VARCHAR(20) NOT NULL,
    provider_subject VARCHAR(255) NOT NULL,
    provider_email VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    last_login_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_account_provider_subject (provider, provider_subject),
    KEY idx_account_providers_account (account_id),
    CONSTRAINT fk_account_providers_account
        FOREIGN KEY (account_id) REFERENCES accounts (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_orders (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_code VARCHAR(32) NOT NULL,
    account_id INT UNSIGNED NOT NULL,
    items LONGTEXT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    fulfillment VARCHAR(20) NOT NULL,
    payment VARCHAR(20) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_customer_orders_code (order_code),
    KEY idx_customer_orders_account_created (account_id, created_at),
    CONSTRAINT fk_customer_orders_account
        FOREIGN KEY (account_id) REFERENCES accounts (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS deleted_records (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    record_type VARCHAR(20) NOT NULL,
    record_id BIGINT UNSIGNED NOT NULL,
    record_data LONGTEXT NOT NULL,
    deleted_by INT UNSIGNED NOT NULL,
    deleted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_deleted_records_type_date (record_type, deleted_at),
    KEY idx_deleted_records_record (record_type, record_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS video_uploads (
    video_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL,
    uploaded_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (video_id),
    UNIQUE KEY uq_video_uploads_stored_name (stored_name),
    KEY idx_video_uploads_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS database_backups (
    backup_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    backup_name VARCHAR(100) NOT NULL,
    backup_data LONGTEXT NOT NULL,
    created_by VARCHAR(150) NOT NULL,
    backup_size BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (backup_id),
    KEY idx_database_backups_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO products
    (category_id, product_name, price, status, sku, image_path, menu_group, offer_type, stock_quantity)
VALUES
    (1, 'Wintermelon Milk Tea', 45.00, 'Available', 'MILK-001', 'Wintermelon Milk Tea.jpg', 'Milk Tea', 'regular', 50),
    (1, 'Chocolate Milk Tea', 45.00, 'Available', 'MILK-002', 'Chocolate Milk Tea.jpg', 'Milk Tea', 'regular', 50),
    (1, 'Taro Milk Tea', 45.00, 'Available', 'MILK-003', 'Taro Milk Tea.jpg', 'Milk Tea', 'regular', 50),
    (1, 'Cookies & Cream', 50.00, 'Available', 'MILK-004', 'Cookies & Cream.jpg', 'Milk Tea', 'regular', 50),
    (1, 'Matcha Milk Tea', 50.00, 'Available', 'MILK-005', 'Matcha Milk Tea.jpg', 'Milk Tea', 'regular', 50),
    (1, 'Strawberry Milk Tea', 50.00, 'Available', 'MILK-006', 'Strawberry Milk Tea.jpg', 'Milk Tea', 'regular', 50),
    (1, 'Special Milk Tea', 100.00, 'Available', 'MILK-007', 'MILKTEA.jpg', 'Milk Tea', 'special', 50),
    (1, 'Premium Milk Tea', 120.00, 'Available', 'MILK-008', 'MILKTEA.jpg', 'Milk Tea', 'special', 50),
    (1, 'Large Special', 140.00, 'Available', 'MILK-009', 'MILKTEA.jpg', 'Milk Tea', 'special', 50),
    (2, 'Lychee', 60.00, 'Available', 'SODA-001', 'Lychee.jpg', 'Fruit Soda', 'regular', 50),
    (2, 'Strawberry', 60.00, 'Available', 'SODA-002', 'Strawberry.jpg', 'Fruit Soda', 'regular', 50),
    (2, 'Four Season', 60.00, 'Available', 'SODA-003', 'Four Season.jpg', 'Fruit Soda', 'regular', 50),
    (2, 'Green Apple', 60.00, 'Available', 'SODA-004', 'Green Apple.jpg', 'Fruit Soda', 'regular', 50),
    (2, 'Blue Lemonade', 60.00, 'Available', 'SODA-005', 'Blue Lemonade.jpg', 'Fruit Soda', 'regular', 50),
    (2, 'Coke Float', 50.00, 'Available', 'SODA-006', 'cokefloat.jpg', 'Fruit Soda', 'regular', 50),
    (2, 'Coffee Float', 60.00, 'Available', 'SODA-007', 'coffeefloat.jpg', 'Fruit Soda', 'regular', 50),
    (5, 'Plain Burger', 30.00, 'Available', 'BURG-001', 'Plain Burger.jpg', 'Burgers', 'regular', 50),
    (5, 'Cheese Burger', 35.00, 'Available', 'BURG-002', 'Cheese Burger.jpg', 'Burgers', 'regular', 50),
    (5, 'Egg Burger', 45.00, 'Available', 'BURG-003', 'Egg Burger.jpg', 'Burgers', 'regular', 50),
    (5, 'Egg & Cheese Burger', 50.00, 'Available', 'BURG-004', 'Egg & Cheese Burger.jpg', 'Burgers', 'regular', 50),
    (5, 'French Fries', 30.00, 'Available', 'COMBO-001', 'French Fries.jpg', 'Combo Snack Menu', 'regular', 50),
    (5, 'Siomai', 20.00, 'Available', 'COMBO-002', 'siomai.jpg', 'Combo Snack Menu', 'regular', 50),
    (5, 'Hotdog in Bun', 65.00, 'Available', 'COMBO-003', 'Hotdog in Bun.jpg', 'Combo Snack Menu', 'regular', 50),
    (5, 'Footlong Hotdog in Bun', 95.00, 'Available', 'COMBO-004', 'Footlong Hotdog in Bun.jpg', 'Combo Snack Menu', 'regular', 50),
    (5, 'Milk Tea w/ Burger', 60.00, 'Available', 'COMBO-005', 'Milk Tea with Burger.jpg', 'Combo Snack Menu', 'regular', 50),
    (5, 'Milk Tea w/ Burger, Fries', 100.00, 'Available', 'COMBO-006', 'Burger with Fries,milktea.png', 'Combo Snack Menu', 'regular', 50),
    (5, 'Milk Tea w/ Burger, Fries, Siomai', 150.00, 'Available', 'COMBO-007', 'siomaifries.png', 'Combo Snack Menu', 'regular', 50);
