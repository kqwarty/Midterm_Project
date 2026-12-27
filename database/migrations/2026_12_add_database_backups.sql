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