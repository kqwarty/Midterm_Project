<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/functions.php';
?>
<aside class="sidebar" aria-label="Administration">
    <a href="<?= e(app_url('admin/dashboard.php')) ?>">Dashboard</a>
    <a href="<?= e(app_url('admin/orders.php')) ?>">Orders</a>
    <a href="<?= e(app_url('admin/products.php')) ?>">Products</a>
    <a href="<?= e(app_url('admin/inventory.php')) ?>">Inventory</a>
    <a href="<?= e(app_url('admin/customers.php')) ?>">Customers</a>
</aside>
