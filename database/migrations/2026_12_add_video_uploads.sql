CREATE TABLE IF NOT EXISTS video_uploads (
    video_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size BIGINT UNSIGNED NOT NULL,
    uploaded_by INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (video_id),
    UNIQUE KEY uq_video_uploads_stored_name (stored_name),
    KEY idx_video_uploads_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
