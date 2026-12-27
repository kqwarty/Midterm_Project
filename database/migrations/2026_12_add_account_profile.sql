SET @add_address_column = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'accounts' AND COLUMN_NAME = 'address') = 0,
    'ALTER TABLE accounts ADD COLUMN address VARCHAR(255) NULL AFTER phone',
    'SELECT 1'
);
PREPARE add_address_statement FROM @add_address_column;
EXECUTE add_address_statement;
DEALLOCATE PREPARE add_address_statement;

SET @add_profile_photo_column = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'accounts' AND COLUMN_NAME = 'profile_photo_data') = 0,
    'ALTER TABLE accounts ADD COLUMN profile_photo_data LONGTEXT NULL AFTER address',
    'SELECT 1'
);
PREPARE add_profile_photo_statement FROM @add_profile_photo_column;
EXECUTE add_profile_photo_statement;
DEALLOCATE PREPARE add_profile_photo_statement;
