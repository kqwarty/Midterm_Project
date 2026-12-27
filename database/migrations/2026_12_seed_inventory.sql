CREATE TABLE IF NOT EXISTS inventory (
    inventory_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    item_name VARCHAR(100) NOT NULL,
    quantity DECIMAL(12,3) NOT NULL DEFAULT 0,
    unit VARCHAR(20) NOT NULL,
    reorder_level DECIMAL(12,3) NOT NULL DEFAULT 0,
    PRIMARY KEY (inventory_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
