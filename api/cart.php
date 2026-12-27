<?php
declare(strict_types=1);
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/../includes/functions.php';

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
$action = (string)($_GET['action'] ?? '');
$cart = $_SESSION['cart'] ?? [];
if (!is_array($cart)) {
    $cart = [];
}

if ($method === 'GET') {
    json_response(['items' => array_values($cart)]);
}

if (!in_array($method, ['POST', 'PATCH', 'DELETE'], true)) {
    header('Allow: GET, POST, PATCH, DELETE');
    json_response(['error' => 'Method not allowed.'], 405);
}

$body = request_json();
if ($action === 'sync' && $method === 'POST') {
    $items = $body['items'] ?? null;
    if (!is_array($items) || count($items) > 100) {
        json_response(['error' => 'The cart contents are invalid.'], 422);
    }

    $syncedCart = [];
    foreach ($items as $item) {
        if (!is_array($item)) {
            json_response(['error' => 'A cart item is invalid.'], 422);
        }
        $productId = filter_var($item['productId'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
        if ($productId === false || $productId < 1 ||
            $quantity === false || $quantity < 1 || $quantity > 99) {
            json_response(['error' => 'Each cart item needs a valid product and quantity.'], 422);
        }
        $key = (string)$productId;
        $syncedCart[$key] = [
            'productId' => (int)$productId,
            'quantity' => min(99, (int)($syncedCart[$key]['quantity'] ?? 0) + $quantity),
        ];
    }
    $_SESSION['cart'] = $syncedCart;
    json_response(['items' => array_values($syncedCart)]);
}

$productId = filter_var($body['productId'] ?? null, FILTER_VALIDATE_INT);
$quantity = filter_var($body['quantity'] ?? null, FILTER_VALIDATE_INT);
if ($productId === false || $productId < 1) {
    json_response(['error' => 'A valid product ID is required.'], 422);
}
$key = (string)$productId;

if ($method === 'DELETE' || $action === 'remove') {
    unset($cart[$key]);
} elseif ($action === 'add' || ($method === 'POST' && $action !== 'update')) {
    if ($quantity === false || $quantity < 1 || $quantity > 99) {
        json_response(['error' => 'Quantity must be between 1 and 99.'], 422);
    }
    $current = (int)($cart[$key]['quantity'] ?? 0);
    $cart[$key] = ['productId' => (int)$productId, 'quantity' => min(99, $current + $quantity)];
} elseif ($action === 'update' || $method === 'PATCH') {
    if ($quantity === false || $quantity < 1 || $quantity > 99) {
        json_response(['error' => 'Quantity must be between 1 and 99.'], 422);
    }
    $cart[$key] = ['productId' => (int)$productId, 'quantity' => $quantity];
} else {
    json_response(['error' => 'Unknown cart action.'], 400);
}

$_SESSION['cart'] = $cart;
json_response(['items' => array_values($cart)]);
