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