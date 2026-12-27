<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/functions.php';

$productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$product = null;
if ($productId && $productId > 0) {
    $query = $pdo->prepare(
        'SELECT product_id, product_name, price, image_path, image_data, menu_group, stock_quantity
         FROM products WHERE product_id = :id LIMIT 1'
    );
    $query->execute(['id' => $productId]);
    $product = $query->fetch() ?: null;
}
if (!$product) {
    http_response_code(404);
}
$pageTitle = $product ? $product['product_name'] : 'Product not found';
require __DIR__ . '/../includes/header.php';
?>
<section class="content-panel">
    <?php if ($product): ?>
        <h1><?= e($product['product_name']) ?></h1>
        <?php if (!empty($product['image_data'])): ?>
            <img src="<?= e($product['image_data']) ?>" alt="<?= e($product['product_name']) ?>" class="product-image">
        <?php else: ?>
            <img src="<?= e(APP_BASE_URL . '/asset/image/' . rawurlencode(basename((string)$product['image_path']))) ?>" alt="<?= e($product['product_name']) ?>" class="product-image">
        <?php endif; ?>
        <p><?= e($product['menu_group']) ?></p>
        <strong>₱<?= number_format((float)$product['price'], 2) ?></strong>
        <p><?= (int)$product['stock_quantity'] > 0 ? 'Available' : 'Currently out of stock' ?></p>
        <a href="<?= e(app_url('customer/menu.php')) ?>">Back to menu</a>
    <?php else: ?>
        <h1>Product not found</h1>
        <p>This menu item may have been removed.</p>
        <a href="<?= e(app_url('customer/menu.php')) ?>">Browse the menu</a>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
