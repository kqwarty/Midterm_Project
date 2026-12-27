<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/constants.php';
$currentPage = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
?>
<nav class="main-nav" aria-label="Main navigation">
    <a href="<?= e(app_url('customer/index.php')) ?>">Home</a>
    <a href="<?= e(app_url('customer/menu.php')) ?>">Menu</a>
    <a href="<?= e(app_url('customer/cart.php')) ?>">Cart</a>
    <a href="<?= e(app_url('customer/profile.php')) ?>">Profile</a>
    <a href="<?= e(app_url('customer/my_orders.php')) ?>">My Orders</a>
</nav>
