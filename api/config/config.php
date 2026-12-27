<?php
declare(strict_types=1);

$localConfigPath = getenv('PATEALAWA_CONFIG_FILE');
if ($localConfigPath === false || $localConfigPath === '') {
    $localConfigPath = __DIR__ . '/../../config/database.local.php';
}
$localConfig = [];
if (is_file($localConfigPath)) {
    $loadedConfig = require $localConfigPath;
    if (!is_array($loadedConfig)) {
        throw new RuntimeException('The local database configuration must return an array.');
    }
    $localConfig = $loadedConfig;
}

$databaseHost = getenv('PATEALAWA_DB_HOST') ?: (string)($localConfig['host'] ?? '127.0.0.1');
$databaseName = getenv('PATEALAWA_DB_NAME') ?: (string)($localConfig['name'] ?? 'patealawa');
$databaseUser = getenv('PATEALAWA_DB_USER') ?: (string)($localConfig['user'] ?? 'root');
$environmentPassword = getenv('PATEALAWA_DB_PASSWORD');
$databasePassword = $environmentPassword !== false
    ? $environmentPassword
    : (string)($localConfig['password'] ?? '');

$dsn = "mysql:host={$databaseHost};dbname={$databaseName};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $databaseUser, $databasePassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $exception) {
    error_log('PaTealawa database connection failed: ' . $exception->getMessage());
    http_response_code(503);
    $isApiRequest = strpos((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/api/') !== false ||
        strpos((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false;
    if ($isApiRequest) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => 'Database unavailable. Verify the database service and deployment configuration.']);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Service unavailable</title>';
        echo '<h1>PaTealawa is temporarily unavailable</h1><p>The database connection could not be established. Contact the site administrator.</p></html>';
    }
    exit;
}
