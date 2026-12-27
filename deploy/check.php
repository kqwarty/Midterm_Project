<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

echo 'PHP ' . PHP_VERSION . PHP_EOL;
if (version_compare(PHP_VERSION, '8.0.0', '<')) {
    fwrite(STDERR, "PHP 8.0 or newer is required.\n");
    exit(1);
}
if (!extension_loaded('pdo_mysql')) {
    fwrite(STDERR, "The PDO MySQL extension (pdo_mysql) is not enabled.\n");
    exit(1);
}

require __DIR__ . '/../config/database.php';
$requiredTables = ['categories', 'products', 'accounts', 'account_providers', 'customer_orders', 'inventory', 'users'];
foreach ($requiredTables as $table) {
    $query = $pdo->query('SELECT 1 FROM `' . $table . '` LIMIT 0');
    if ($query === false) {
        fwrite(STDERR, 'Could not verify required table ' . $table . ".\n");
        exit(1);
    }
}

$accountColumns = $pdo->query('SHOW COLUMNS FROM accounts')->fetchAll(PDO::FETCH_COLUMN);
foreach (['address', 'profile_photo_data'] as $requiredColumn) {
    if (!in_array($requiredColumn, $accountColumns, true)) {
        fwrite(STDERR, 'Missing accounts.' . $requiredColumn . '; apply database/migrations/2026_12_add_account_profile.sql first.' . PHP_EOL);
        exit(1);
    }
}

echo "MySQL connection and required tables are available.\n";
