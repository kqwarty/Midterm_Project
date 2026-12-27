<?php
declare(strict_types=1);
require_once __DIR__ . '/../api/session.php';
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin-login.php');
    exit;
}
$adminName = htmlspecialchars((string)$_SESSION['admin_name'], ENT_QUOTES, 'UTF-8');
