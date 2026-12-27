<?php
declare(strict_types=1);

$scriptDirectory = str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/')));
$basePath = preg_replace('~/(customer|admin|staff|auth|api|process)(/.*)?$~', '', $scriptDirectory);
$basePath = rtrim((string)$basePath, '/');

if (!defined('APP_BASE_URL')) {
    define('APP_BASE_URL', $basePath);
}
if (!defined('APP_NAME')) {
    define('APP_NAME', 'PaTealawa');
}
if (!defined('APP_ASSETS_URL')) {
    define('APP_ASSETS_URL', APP_BASE_URL . '/assets');
}
