<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';
$pageTitle = 'Order placed';
require __DIR__ . '/../includes/header.php';
?>
<section class="content-panel">
    <h1>Thank you for your order!</h1>
    <p>Your order has been received. You can follow its progress from your order history.</p>
    <a class="form-button" href="<?= e(app_url('customer/my_orders.php')) ?>">View my orders</a>
    <a href="<?= e(app_url('customer/menu.php')) ?>">Continue shopping</a>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
