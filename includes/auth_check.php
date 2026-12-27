<?php
declare(strict_types=1);

require_once __DIR__ . '/../api/session.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/functions.php';

if (!isset($_SESSION['account_id'])) {
    header('Location: ' . app_url('auth/login.php'), true, 303);
    exit;
}
