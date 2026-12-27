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