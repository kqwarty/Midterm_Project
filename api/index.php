<?php
declare(strict_types=1);

require __DIR__ . '/config/config.php';
require __DIR__ . '/session.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(array $body, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
    exit;
}

function requestBody(): array
{
    $body = json_decode(file_get_contents('php://input'), true);
    return is_array($body) ? $body : [];
}

function normalizeIdentifier(string $identifier): string
{
    $identifier = trim($identifier);
    return strpos($identifier, '@') !== false
        ? strtolower($identifier)
        : preg_replace('/[^\d+]/', '', $identifier);
}

function publicAccount(array $row): array
{
    return [
        'username' => $row['username'],
        'identifier' => $row['identifier'],
        'email' => $row['email'],
        'phone' => $row['phone'],
    ];
}

function requireMethod(string $method): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        header('Allow: ' . $method);
        respond(['error' => 'Method not allowed.'], 405);
    }
}

function requireAdmin(): void
{
    if (!isset($_SESSION['admin_id'])) {
        respond(['error' => 'Log in with an administrator account.'], 401);
    }
}

function archiveDeletedRecord(PDO $pdo, string $type, int $recordId, array $data): void
{
    $archive = $pdo->prepare(
        'INSERT INTO deleted_records (record_type, record_id, record_data, deleted_by)
         VALUES (:record_type, :record_id, :record_data, :deleted_by)'
    );
    $archive->execute([
        'record_type' => $type,
        'record_id' => $recordId,
        'record_data' => json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        'deleted_by' => (int)$_SESSION['admin_id'],
    ]);
}

function insertArchivedRow(PDO $pdo, string $table, array $data, array $allowedFields): void
{
    $fields = array_values(array_intersect($allowedFields, array_keys($data)));
    if (!$fields) {
        throw new RuntimeException('The saved record has no restorable fields.');
    }

    $columns = implode(', ', array_map(static fn(string $field): string => '`' . $field . '`', $fields));
    $placeholders = implode(', ', array_map(static fn(string $field): string => ':' . $field, $fields));
    $insert = $pdo->prepare("INSERT INTO `{$table}` ({$columns}) VALUES ({$placeholders})");
    $insert->execute(array_intersect_key($data, array_flip($fields)));
}

function restoreDeletedRecord(PDO $pdo, array $archive): void
{
    $data = json_decode((string)$archive['record_data'], true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($data)) {
        throw new RuntimeException('The saved record data is invalid.');
    }

    if ($archive['record_type'] === 'product') {
        insertArchivedRow($pdo, 'products', $data, [
            'product_id', 'category_id', 'product_name', 'price', 'status', 'sku', 'image_path',
            'image_data', 'menu_group', 'offer_type', 'stock_quantity', 'created_at', 'updated_at',
        ]);
        return;
    }

    if ($archive['record_type'] === 'inventory') {
        insertArchivedRow($pdo, 'inventory', $data, [
            'inventory_id', 'item_name', 'quantity', 'unit', 'reorder_level',
        ]);
        return;
    }

    if ($archive['record_type'] === 'customer') {
        $account = $data['account'] ?? null;
        $providers = $data['providers'] ?? [];
        if (!is_array($account) || !is_array($providers)) {
            throw new RuntimeException('The saved customer data is invalid.');
        }
        insertArchivedRow($pdo, 'accounts', $account, [
            'id', 'username', 'identifier', 'email', 'phone', 'address', 'profile_photo_data',
            'profile_photo', 'password_hash', 'created_at',
        ]);
        foreach ($providers as $provider) {
            if (!is_array($provider)) {
                throw new RuntimeException('The saved customer sign-in data is invalid.');
            }
            insertArchivedRow($pdo, 'account_providers', $provider, [
                'id', 'account_id', 'provider', 'provider_subject', 'provider_email',
                'created_at', 'last_login_at',
            ]);
        }
        return;
    }

    if ($archive['record_type'] === 'order') {
        $items = json_decode((string)($data['items'] ?? ''), true);
        if (!is_array($items)) {
            throw new RuntimeException('The saved order items are invalid.');
        }
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $productId = filter_var($item['productId'] ?? $item['id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
            if ($productId === false || $productId < 1 || $quantity === false || $quantity < 1) {
                throw new RuntimeException('The saved order contains an invalid product quantity.');
            }
            $stock = $pdo->prepare(
                'UPDATE products SET stock_quantity = stock_quantity - :quantity
                 WHERE product_id = :product_id AND stock_quantity >= :available_quantity'
            );
            $stock->execute([
                'quantity' => $quantity,
                'available_quantity' => $quantity,
                'product_id' => $productId,
            ]);
            if ($stock->rowCount() === 0) {
                $productCheck = $pdo->prepare('SELECT product_id FROM products WHERE product_id = :id');
                $productCheck->execute(['id' => $productId]);
                if ($productCheck->fetch()) {
                    throw new DomainException('There is not enough product stock to restore this order.');
                }
            }
        }
        insertArchivedRow($pdo, 'customer_orders', $data, [
            'id', 'order_code', 'account_id', 'items', 'subtotal', 'delivery_fee', 'total',
            'fulfillment', 'payment', 'payment_receipt', 'status', 'created_at',
        ]);
        return;
    }

    throw new RuntimeException('This record type cannot be restored.');
}

function productRecord(array $row): array
{
    return [
        'id' => (int)$row['product_id'],
        'sku' => (string)($row['sku'] ?? ''),
        'name' => (string)$row['product_name'],
        'price' => (float)$row['price'],
        'type' => (string)$row['offer_type'],
        'group' => (string)$row['menu_group'],
        'image' => (string)$row['image_path'],
        'imageData' => (string)($row['image_data'] ?? ''),
        'quantity' => (int)$row['stock_quantity'],
        'status' => (string)$row['status'],
    ];
}

$menuGroups = ['Milk Tea', 'Fruit Soda', 'Burgers', 'Combo Snack Menu'];

$action = $_GET['action'] ?? '';

try {
    if ($action === 'admin-trash') {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $query = $pdo->query(
                'SELECT id, record_type, record_id, record_data, deleted_at
                 FROM deleted_records ORDER BY deleted_at DESC, id DESC'
            );
            $records = [];
            foreach ($query->fetchAll() as $row) {
                $data = json_decode((string)$row['record_data'], true);
                $records[] = [
                    'id' => (int)$row['id'],
                    'type' => (string)$row['record_type'],
                    'recordId' => (int)$row['record_id'],
                    'name' => (string)($data['product_name'] ?? $data['item_name'] ?? $data['account']['username'] ?? $data['order_code'] ?? 'Deleted record'),
                    'deletedAt' => (string)$row['deleted_at'],
                ];
            }
            respond(['records' => $records]);
        }
        requireMethod('POST');
        $body = requestBody();
        $trashId = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT);
        if ($trashId === false || $trashId < 1) {
            respond(['error' => 'A valid recycle bin record ID is required.'], 422);
        }

        $pdo->beginTransaction();
        try {
            $query = $pdo->prepare('SELECT * FROM deleted_records WHERE id = :id FOR UPDATE');
            $query->execute(['id' => $trashId]);
            $archive = $query->fetch();
            if (!$archive) {
                $pdo->rollBack();
                respond(['error' => 'Recycle bin record not found.'], 404);
            }
            restoreDeletedRecord($pdo, $archive);
            $removeArchive = $pdo->prepare('DELETE FROM deleted_records WHERE id = :id');
            $removeArchive->execute(['id' => $trashId]);
            $pdo->commit();
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            respond(['error' => $exception->getMessage()], 409);
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($exception->getCode() === '23000') {
                respond(['error' => 'This record conflicts with data that already exists. The archived copy is still available.'], 409);
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
        respond(['ok' => true]);
    }

    if ($action === 'menu-products') {
        requireMethod('GET');
        $query = $pdo->query(
            'SELECT product_id, sku, product_name, price, status, image_path,
                    image_data, menu_group, offer_type, stock_quantity
             FROM products ORDER BY product_name'
        );
        respond(['products' => array_map('productRecord', $query->fetchAll())]);
    }

    if ($action === 'admin-products') {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $query = $pdo->query(
                'SELECT product_id, sku, product_name, price, status, image_path,
                        image_data, menu_group, offer_type, stock_quantity
                 FROM products WHERE menu_group <> "Legacy" ORDER BY product_id'
            );
            respond(['products' => array_map('productRecord', $query->fetchAll())]);
        }

        $body = requestBody();
        $method = $_SERVER['REQUEST_METHOD'];
        if (!in_array($method, ['POST', 'PATCH', 'DELETE'], true)) {
            header('Allow: GET, POST, PATCH, DELETE');
            respond(['error' => 'Method not allowed.'], 405);
        }

        $productId = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT);
        if ($method === 'DELETE') {
            if ($productId === false || $productId < 1) {
                respond(['error' => 'A valid product ID is required.'], 422);
            }
            $pdo->beginTransaction();
            try {
                $select = $pdo->prepare('SELECT * FROM products WHERE product_id = :id FOR UPDATE');
                $select->execute(['id' => $productId]);
                $product = $select->fetch();
                if (!$product) {
                    $pdo->rollBack();
                    respond(['error' => 'Product not found.'], 404);
                }
                archiveDeletedRecord($pdo, 'product', (int)$productId, $product);
                $delete = $pdo->prepare('DELETE FROM products WHERE product_id = :id');
                $delete->execute(['id' => $productId]);
                $pdo->commit();
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($exception->getCode() === '23000') {
                    respond(['error' => 'This product is used by existing sales and cannot be deleted. Set its stock to 0 instead.'], 409);
                }
                throw $exception;
            }
            respond(['ok' => true]);
        }

        $sku = trim((string)($body['sku'] ?? ''));
        $name = trim((string)($body['name'] ?? ''));
        $group = (string)($body['group'] ?? '');
        $type = (string)($body['type'] ?? 'regular');
        $image = trim((string)($body['image'] ?? 'MILKTEA.jpg'));
        $imageData = (string)($body['imageData'] ?? '');
        $price = filter_var($body['price'] ?? null, FILTER_VALIDATE_FLOAT);
        $quantity = filter_var($body['quantity'] ?? null, FILTER_VALIDATE_INT);
        if ($sku === '' || strlen($sku) > 32 || $name === '' || strlen($name) > 100 ||
            !in_array($group, $menuGroups, true) ||
            !in_array($type, ['regular', 'special'], true) ||
            $image === '' || strlen($image) > 255 || strlen($imageData) > 1400000 ||
            $price === false || $price <= 0 || $price > 100000 ||
            $quantity === false || $quantity < 0) {
            respond(['error' => 'Enter a valid product name, price, menu group, and stock quantity.'], 422);
        }
        if ($method === 'PATCH') {
            $skuQuery = $pdo->prepare(
                'SELECT product_id FROM products WHERE sku = :sku AND product_id <> :id LIMIT 1'
            );
            $skuQuery->execute(['sku' => $sku, 'id' => $productId]);
        } else {
            $skuQuery = $pdo->prepare(
                'SELECT product_id FROM products WHERE sku = :sku LIMIT 1'
            );
            $skuQuery->execute(['sku' => $sku]);
        }
        if ($skuQuery->fetch()) {
            respond(['error' => 'That product code is already in use.'], 409);
        }
        $categoryId = match ($group) {
            'Fruit Soda' => 2,
            'Burgers', 'Combo Snack Menu' => 5,
            default => 1,
        };
        if ($method === 'POST') {
            $insert = $pdo->prepare(
                'INSERT INTO products
                 (category_id, product_name, price, status, sku, image_path, image_data,
                  menu_group, offer_type, stock_quantity)
                 VALUES (:category_id, :name, :price, "Available", :sku, :image, :image_data,
                         :menu_group, :offer_type, :quantity)'
            );
            $insert->execute([
                'category_id' => $categoryId,
                'name' => $name,
                'price' => $price,
                'sku' => $sku,
                'image' => $image,
                'image_data' => $imageData !== '' ? $imageData : null,
                'menu_group' => $group,
                'offer_type' => $type,
                'quantity' => $quantity,
            ]);
            $productId = (int)$pdo->lastInsertId();
        } else {
            if ($productId === false || $productId < 1) {
                respond(['error' => 'A valid product ID is required.'], 422);
            }
            $update = $pdo->prepare(
                'UPDATE products
                 SET category_id = :category_id, product_name = :name, price = :price,
                     sku = :sku, image_path = :image, image_data = :image_data,
                     menu_group = :menu_group, offer_type = :offer_type,
                     stock_quantity = :quantity
                 WHERE product_id = :id'
            );
            $update->execute([
                'category_id' => $categoryId,
                'name' => $name,
                'price' => $price,
                'sku' => $sku,
                'image' => $image,
                'image_data' => $imageData !== '' ? $imageData : null,
                'menu_group' => $group,
                'offer_type' => $type,
                'quantity' => $quantity,
                'id' => $productId,
            ]);
            if ($update->rowCount() === 0) {
                $check = $pdo->prepare('SELECT product_id FROM products WHERE product_id = :id');
                $check->execute(['id' => $productId]);
                if (!$check->fetch()) {
                    respond(['error' => 'Product not found.'], 404);
                }
            }
        }
        $query = $pdo->prepare(
            'SELECT product_id, sku, product_name, price, status, image_path,
                    image_data, menu_group, offer_type, stock_quantity
             FROM products WHERE product_id = :id'
        );
        $query->execute(['id' => $productId]);
        respond(['product' => productRecord($query->fetch())], $method === 'POST' ? 201 : 200);
    }

    if ($action === 'admin-inventory') {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $query = $pdo->query(
                'SELECT inventory_id, item_name, quantity, unit, reorder_level
                 FROM inventory ORDER BY inventory_id'
            );
            $items = [];
            foreach ($query->fetchAll() as $row) {
                $items[] = [
                    'id' => (int)$row['inventory_id'],
                    'name' => $row['item_name'],
                    'quantity' => (float)$row['quantity'],
                    'unit' => $row['unit'],
                    'threshold' => (float)$row['reorder_level'],
                ];
            }
            respond(['inventory' => $items]);
        }
        $body = requestBody();
        $method = $_SERVER['REQUEST_METHOD'];
        if (!in_array($method, ['POST', 'PATCH', 'DELETE'], true)) {
            header('Allow: GET, POST, PATCH, DELETE');
            respond(['error' => 'Method not allowed.'], 405);
        }
        $itemId = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT);
        if ($method === 'DELETE') {
            if ($itemId === false || $itemId < 1) {
                respond(['error' => 'A valid inventory ID is required.'], 422);
            }
            $pdo->beginTransaction();
            try {
                $select = $pdo->prepare('SELECT * FROM inventory WHERE inventory_id = :id FOR UPDATE');
                $select->execute(['id' => $itemId]);
                $item = $select->fetch();
                if (!$item) {
                    $pdo->rollBack();
                    respond(['error' => 'Inventory item not found.'], 404);
                }
                archiveDeletedRecord($pdo, 'inventory', (int)$itemId, $item);
                $delete = $pdo->prepare('DELETE FROM inventory WHERE inventory_id = :id');
                $delete->execute(['id' => $itemId]);
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            respond(['ok' => true]);
        }
        $name = trim((string)($body['name'] ?? ''));
        $unit = trim((string)($body['unit'] ?? ''));
        $quantity = filter_var($body['quantity'] ?? null, FILTER_VALIDATE_FLOAT);
        $threshold = filter_var($body['threshold'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($name === '' || strlen($name) > 100 || $unit === '' || strlen($unit) > 20 ||
            $quantity === false || $quantity < 0 || $threshold === false || $threshold < 0) {
            respond(['error' => 'Enter a valid inventory name, quantity, unit, and threshold.'], 422);
        }
        if ($method === 'POST') {
            $insert = $pdo->prepare(
                'INSERT INTO inventory (item_name, quantity, unit, reorder_level)
                 VALUES (:name, :quantity, :unit, :threshold)'
            );
            $insert->execute([
                'name' => $name,
                'quantity' => $quantity,
                'unit' => $unit,
                'threshold' => $threshold,
            ]);
            $itemId = (int)$pdo->lastInsertId();
        } else {
            if ($itemId === false || $itemId < 1) {
                respond(['error' => 'A valid inventory ID is required.'], 422);
            }
            $update = $pdo->prepare(
                'UPDATE inventory
                 SET item_name = :name, quantity = :quantity, unit = :unit,
                     reorder_level = :threshold
                 WHERE inventory_id = :id'
            );
            $update->execute([
                'name' => $name,
                'quantity' => $quantity,
                'unit' => $unit,
                'threshold' => $threshold,
                'id' => $itemId,
            ]);
            if ($update->rowCount() === 0) {
                $check = $pdo->prepare('SELECT inventory_id FROM inventory WHERE inventory_id = :id');
                $check->execute(['id' => $itemId]);
                if (!$check->fetch()) {
                    respond(['error' => 'Inventory item not found.'], 404);
                }
            }
        }
        respond(['ok' => true, 'id' => $itemId], $method === 'POST' ? 201 : 200);
    }

    if ($action === 'register') {
        requireMethod('POST');
        $body = requestBody();
        $username = trim((string)($body['username'] ?? ''));
        $identifier = normalizeIdentifier((string)($body['identifier'] ?? ''));
        $password = (string)($body['password'] ?? '');
        $email = filter_var($identifier, FILTER_VALIDATE_EMAIL) ? $identifier : '';
        $phone = $email === '' ? $identifier : '';

        if ($username === '' || strlen($username) > 100 || $password === '' ||
            (!$email && !preg_match('/^\+?\d{7,15}$/', $phone))) {
            respond(['error' => 'Enter a name, valid email or phone number, and password.'], 422);
        }

        $insert = $pdo->prepare(
            'INSERT INTO accounts (username, identifier, email, phone, password_hash)
             VALUES (:username, :identifier, :email, :phone, :password_hash)'
        );
        try {
            $insert->execute([
                'username' => $username,
                'identifier' => $identifier,
                'email' => $email,
                'phone' => $phone,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            ]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                respond(['error' => 'An account with that email or phone number already exists.'], 409);
            }
            throw $exception;
        }

        session_regenerate_id(true);
        $_SESSION = [];
        respond(['account' => [
            'username' => $username,
            'identifier' => $identifier,
            'email' => $email,
            'phone' => $phone,
        ]], 201);
    }

    if ($action === 'login') {
        requireMethod('POST');
        $body = requestBody();
        $identifier = normalizeIdentifier((string)($body['identifier'] ?? ''));
        $password = (string)($body['password'] ?? '');

        $query = $pdo->prepare('SELECT * FROM accounts WHERE identifier = :identifier LIMIT 1');
        $query->execute(['identifier' => $identifier]);
        $account = $query->fetch();
        if (!$account || !password_verify($password, $account['password_hash'])) {
            respond(['error' => 'Email or phone number and password do not match an account.'], 401);
        }

        session_regenerate_id(true);
        $_SESSION = [];
        $_SESSION['account_id'] = (int)$account['id'];
        $_SESSION['account_name'] = $account['username'];
        respond(['account' => publicAccount($account)]);
    }

    if ($action === 'account-session') {
        requireMethod('GET');
        if (!isset($_SESSION['account_id'])) {
            respond(['error' => 'Log in to continue.'], 401);
        }
        $query = $pdo->prepare(
            'SELECT id, username, identifier, email, phone
             FROM accounts WHERE id = :account_id LIMIT 1'
        );
        $query->execute(['account_id' => (int)$_SESSION['account_id']]);
        $account = $query->fetch();
        if (!$account) {
            $_SESSION = [];
            session_destroy();
            respond(['error' => 'The signed-in account could not be found.'], 404);
        }
        $accountData = publicAccount($account);
        if (isset($_SESSION['account_provider'])) {
            $accountData['authProvider'] = (string)$_SESSION['account_provider'];
        }
        respond(['account' => $accountData]);
    }

    if ($action === 'account-profile') {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            requireMethod('GET');
        } else {
            requireMethod('PATCH');
        }
        if (!isset($_SESSION['account_id'])) {
            respond(['error' => 'Log in to manage your profile.'], 401);
        }

        $profileQuery = $pdo->prepare(
            'SELECT id, username, identifier, email, phone, address, profile_photo_data
             FROM accounts WHERE id = :account_id LIMIT 1'
        );
        $profileQuery->execute(['account_id' => (int)$_SESSION['account_id']]);
        $profile = $profileQuery->fetch();
        if (!$profile) {
            respond(['error' => 'The signed-in account could not be found.'], 404);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            respond(['profile' => [
                'name' => $profile['username'],
                'email' => $profile['email'],
                'phone' => $profile['phone'],
                'address' => $profile['address'],
                'profilePhoto' => $profile['profile_photo_data'] ?? '',
            ]]);
        }

        $body = requestBody();
        $name = trim((string)($body['name'] ?? ''));
        $email = strtolower(trim((string)($body['email'] ?? '')));
        $phone = preg_replace('/[^\d+]/', '', trim((string)($body['phone'] ?? '')));
        $address = trim((string)($body['address'] ?? ''));
        if ($name === '' || strlen($name) > 100 ||
            ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255)) ||
            ($phone !== '' && !preg_match('/^\+?\d{7,15}$/', $phone)) ||
            strlen($address) > 255) {
            respond(['error' => 'Enter a valid name, email, phone number, and address.'], 422);
        }

        $photo = $profile['profile_photo_data'];
        if (array_key_exists('profilePhoto', $body)) {
            $photo = (string)$body['profilePhoto'];
            if ($photo !== '') {
                if (strlen($photo) > 300000 ||
                    !preg_match('/^data:image\/jpeg;base64,([A-Za-z0-9+\/=]+)$/', $photo, $photoMatch)) {
                    respond(['error' => 'The profile photo must be a small JPEG image.'], 422);
                }
                $photoBytes = base64_decode($photoMatch[1], true);
                $photoInfo = $photoBytes === false ? false : @getimagesizefromstring($photoBytes);
                if ($photoInfo === false || $photoInfo['mime'] !== 'image/jpeg' || strlen($photoBytes) > 200000) {
                    respond(['error' => 'The profile photo is invalid or too large.'], 422);
                }
            } else {
                $photo = null;
            }
        }

        $identifier = (string)$profile['identifier'];
        if ($profile['email'] !== '' && $identifier === $profile['email']) {
            $identifier = $email !== '' ? $email : ($phone !== '' ? $phone : $identifier);
        } elseif ($profile['phone'] !== '' && $identifier === $profile['phone']) {
            $identifier = $phone !== '' ? $phone : ($email !== '' ? $email : $identifier);
        }

        $updateProfile = $pdo->prepare(
            'UPDATE accounts
             SET username = :username, identifier = :identifier, email = :email,
                 phone = :phone, address = :address, profile_photo_data = :photo
             WHERE id = :account_id'
        );
        try {
            $updateProfile->execute([
                'username' => $name,
                'identifier' => $identifier,
                'email' => $email,
                'phone' => $phone,
                'address' => $address,
                'photo' => $photo,
                'account_id' => (int)$profile['id'],
            ]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                respond(['error' => 'That sign-in email or phone number is already in use.'], 409);
            }
            throw $exception;
        }
        $_SESSION['account_name'] = $name;
        respond(['profile' => [
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'address' => $address,
            'profilePhoto' => $photo ?? '',
        ]]);
    }

    if ($action === 'admin-login') {
        requireMethod('POST');
        $body = requestBody();
        $username = trim((string)($body['username'] ?? ''));
        $password = (string)($body['password'] ?? '');
        $query = $pdo->prepare(
            "SELECT user_id, username, password, role, full_name
             FROM users WHERE username = :username LIMIT 1"
        );
        $query->execute(['username' => $username]);
        $admin = $query->fetch();

        if (!$admin || $admin['role'] !== 'admin') {
            respond(['error' => 'The administrator username or password is incorrect.'], 401);
        }

        $validPassword = password_verify($password, $admin['password']);
        if (!$validPassword && hash_equals((string)$admin['password'], $password)) {
            $upgrade = $pdo->prepare('UPDATE users SET password = :password WHERE user_id = :user_id');
            $upgrade->execute([
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'user_id' => (int)$admin['user_id'],
            ]);
            $validPassword = true;
        }
        if (!$validPassword) {
            respond(['error' => 'The administrator username or password is incorrect.'], 401);
        }

        session_regenerate_id(true);
        $_SESSION = [];
        $_SESSION['admin_id'] = (int)$admin['user_id'];
        $_SESSION['admin_name'] = $admin['full_name'];
        respond(['admin' => ['username' => $admin['username'], 'name' => $admin['full_name']]]);
    }

    if ($action === 'admin-session') {
        requireMethod('GET');
        requireAdmin();
        respond(['admin' => [
            'id' => (int)$_SESSION['admin_id'],
            'name' => (string)$_SESSION['admin_name'],
        ]]);
    }

    if ($action === 'store-settings') {
        requireMethod('GET');
        $query = $pdo->query(
            'SELECT shop_name, phone, address, operating_hours, announcement
             FROM store_settings WHERE setting_id = 1'
        );
        $settings = $query->fetch();
        if (!$settings) {
            respond(['error' => 'Store details are not available.'], 503);
        }
        respond(['settings' => [
            'shopName' => $settings['shop_name'],
            'phone' => $settings['phone'],
            'address' => $settings['address'],
            'hours' => $settings['operating_hours'],
            'announcement' => $settings['announcement'],
        ]]);
    }

    if ($action === 'admin-settings') {
        requireAdmin();
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $query = $pdo->query(
                'SELECT shop_name, phone, address, operating_hours, announcement
                 FROM store_settings WHERE setting_id = 1'
            );
            $settings = $query->fetch();
            if (!$settings) {
                respond(['error' => 'Store settings are not initialized. Run the store settings database migration.'], 503);
            }
            respond(['settings' => [
                'shopName' => $settings['shop_name'],
                'phone' => $settings['phone'],
                'address' => $settings['address'],
                'hours' => $settings['operating_hours'],
                'announcement' => $settings['announcement'],
            ]]);
        }
        requireMethod('PATCH');
        $body = requestBody();
        $settings = [
            'shopName' => trim((string)($body['shopName'] ?? '')),
            'phone' => trim((string)($body['phone'] ?? '')),
            'address' => trim((string)($body['address'] ?? '')),
            'hours' => trim((string)($body['hours'] ?? '')),
            'announcement' => trim((string)($body['announcement'] ?? '')),
        ];
        if ($settings['shopName'] === '' || strlen($settings['shopName']) > 100 ||
            strlen($settings['phone']) > 50 || strlen($settings['address']) > 255 ||
            strlen($settings['hours']) > 255 || strlen($settings['announcement']) > 5000) {
            respond(['error' => 'Enter valid store details. The announcement must be 5,000 characters or fewer.'], 422);
        }
        $update = $pdo->prepare(
            'UPDATE store_settings
             SET shop_name = :shop_name, phone = :phone, address = :address,
                 operating_hours = :operating_hours, announcement = :announcement
             WHERE setting_id = 1'
        );
        $update->execute([
            'shop_name' => $settings['shopName'],
            'phone' => $settings['phone'],
            'address' => $settings['address'],
            'operating_hours' => $settings['hours'],
            'announcement' => $settings['announcement'],
        ]);
        if ($update->rowCount() === 0) {
            $check = $pdo->query('SELECT setting_id FROM store_settings WHERE setting_id = 1');
            if (!$check->fetch()) {
                respond(['error' => 'Store settings are not initialized. Run the store settings database migration.'], 503);
            }
        }
        respond(['settings' => $settings]);
    }

    if ($action === 'admin-backup' || $action === 'admin-backups') {
        requireAdmin();
        $method = $_SERVER['REQUEST_METHOD'];
        $backupTables = [
            'categories', 'products', 'inventory', 'store_settings', 'users',
            'accounts', 'account_providers', 'customer_orders', 'deleted_records',
        ];
        $backupColumns = [];
        foreach ($backupTables as $table) {
            $columns = $pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll(PDO::FETCH_COLUMN);
            if (!$columns) {
                respond(['error' => 'The database table ' . $table . ' is not ready for backup. Run the required database migrations.'], 503);
            }
            $backupColumns[$table] = $columns;
        }

        if ($action === 'admin-backups' && $method === 'GET') {
            $query = $pdo->query(
                'SELECT backup_id, backup_name, created_by, created_at, backup_size
                 FROM database_backups ORDER BY created_at DESC, backup_id DESC'
            );
            $records = array_map(static function (array $row): array {
                return [
                    'id' => (int)$row['backup_id'],
                    'name' => (string)$row['backup_name'],
                    'createdBy' => (string)$row['created_by'],
                    'createdAt' => (string)$row['created_at'],
                    'size' => (int)$row['backup_size'],
                ];
            }, $query->fetchAll());
            respond(['backups' => $records]);
        }

        if ($action === 'admin-backups' && $method === 'POST') {
            $tables = [];
            foreach ($backupTables as $table) {
                $tables[$table] = $pdo->query("SELECT * FROM `{$table}`")->fetchAll();
            }
            $backup = [
                'format' => 'patealawa-backup',
                'version' => 1,
                'createdAt' => gmdate(DATE_ATOM),
                'tables' => $tables,
            ];
            $backupJson = json_encode($backup, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            $backupSize = strlen($backupJson);
            $maxPacket = (int)$pdo->query('SELECT @@max_allowed_packet')->fetchColumn();
            if ($backupSize > min(80 * 1024 * 1024, max(0, $maxPacket - 1024))) {
                respond(['error' => 'This backup is too large to store in MySQL. Download it instead or increase MySQL max_allowed_packet.'], 413);
            }
            $backupName = 'Backup ' . date('Y-m-d H:i:s');
            $save = $pdo->prepare(
                'INSERT INTO database_backups (backup_name, backup_data, created_by, backup_size)
                 VALUES (:backup_name, :backup_data, :created_by, :backup_size)'
            );
            $save->execute([
                'backup_name' => $backupName,
                'backup_data' => $backupJson,
                'created_by' => (string)($_SESSION['admin_name'] ?? 'Administrator'),
                'backup_size' => $backupSize,
            ]);
            respond(['saved' => true, 'id' => (int)$pdo->lastInsertId(), 'name' => $backupName]);
        }

        if ($action === 'admin-backups' && $method === 'DELETE') {
            $body = requestBody();
            $backupId = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT);
            if ($backupId === false || $backupId < 1) {
                respond(['error' => 'A valid saved backup ID is required.'], 422);
            }
            $delete = $pdo->prepare('DELETE FROM database_backups WHERE backup_id = :id');
            $delete->execute(['id' => $backupId]);
            if ($delete->rowCount() === 0) {
                respond(['error' => 'Saved backup not found.'], 404);
            }
            respond(['deleted' => true]);
        }

        if ($action === 'admin-backups') {
            requireMethod('PATCH');
            $body = requestBody();
            $backupId = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT);
            if ($backupId === false || $backupId < 1) {
                respond(['error' => 'A valid saved backup ID is required.'], 422);
            }
            $saved = $pdo->prepare('SELECT backup_data FROM database_backups WHERE backup_id = :id');
            $saved->execute(['id' => $backupId]);
            $savedBackup = $saved->fetchColumn();
            if ($savedBackup === false) {
                respond(['error' => 'Saved backup not found.'], 404);
            }
            $backup = json_decode((string)$savedBackup, true);
        } else {
            if ($method === 'GET') {
                $tables = [];
                foreach ($backupTables as $table) {
                    $tables[$table] = $pdo->query("SELECT * FROM `{$table}`")->fetchAll();
                }
                respond(['backup' => [
                    'format' => 'patealawa-backup',
                    'version' => 1,
                    'createdAt' => gmdate(DATE_ATOM),
                    'tables' => $tables,
                ]]);
            }
            requireMethod('POST');
            $contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
            if ($contentLength > 80 * 1024 * 1024) {
                respond(['error' => 'The backup file is too large to restore.'], 413);
            }
            $body = requestBody();
            $backup = $body['backup'] ?? null;
        }
        if (!is_array($backup) || ($backup['format'] ?? null) !== 'patealawa-backup' ||
            ($backup['version'] ?? null) !== 1 || !is_array($backup['tables'] ?? null)) {
            respond(['error' => 'This is not a supported PaTealawa backup file.'], 422);
        }
        foreach ($backupTables as $table) {
            if (!isset($backup['tables'][$table]) || !is_array($backup['tables'][$table])) {
                respond(['error' => 'The backup is incomplete. Missing table data for ' . $table . '.'], 422);
            }
            foreach ($backup['tables'][$table] as $row) {
                if (!is_array($row) || array_diff(array_keys($row), $backupColumns[$table])) {
                    respond(['error' => 'The backup contains invalid data for ' . $table . '.'], 422);
                }
            }
        }
        $hasAdmin = false;
        foreach ($backup['tables']['users'] as $user) {
            if (($user['role'] ?? '') === 'admin') {
                $hasAdmin = true;
                break;
            }
        }
        if (!$hasAdmin) {
            respond(['error' => 'The backup does not contain an administrator account.'], 422);
        }

        $deleteOrder = ['account_providers', 'customer_orders', 'deleted_records', 'products', 'inventory', 'accounts', 'categories', 'store_settings', 'users'];
        $insertOrder = ['categories', 'users', 'accounts', 'products', 'inventory', 'store_settings', 'account_providers', 'customer_orders', 'deleted_records'];
        try {
            $pdo->beginTransaction();
            foreach ($deleteOrder as $table) {
                $pdo->exec("DELETE FROM `{$table}`");
            }
            foreach ($insertOrder as $table) {
                foreach ($backup['tables'][$table] as $row) {
                    if (!$row) {
                        continue;
                    }
                    $columns = array_keys($row);
                    $quotedColumns = implode(', ', array_map(static fn(string $column): string => '`' . $column . '`', $columns));
                    $placeholders = implode(', ', array_map(static fn(string $column): string => ':' . $column, $columns));
                    $insert = $pdo->prepare("INSERT INTO `{$table}` ({$quotedColumns}) VALUES ({$placeholders})");
                    $insert->execute($row);
                }
            }
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('PaTealawa backup restore failed: ' . $exception->getMessage());
            respond(['error' => 'The backup could not be restored. No changes were kept. Check that the backup matches this database version.'], 422);
        }
        respond(['restored' => true]);
    }

    if ($action === 'admin-customers') {
        requireAdmin();
        $method = $_SERVER['REQUEST_METHOD'];
        if ($method === 'GET') {
            $query = $pdo->query(
                'SELECT a.id, a.username, a.identifier, a.email, a.phone, a.created_at,
                        (SELECT GROUP_CONCAT(DISTINCT p.provider ORDER BY p.provider SEPARATOR ",")
                         FROM account_providers p WHERE p.account_id = a.id) AS providers,
                        (SELECT MAX(p.last_login_at)
                         FROM account_providers p WHERE p.account_id = a.id) AS last_login_at
                 FROM accounts a ORDER BY a.created_at DESC'
            );
            $customers = [];
            foreach ($query->fetchAll() as $customer) {
                $customers[] = [
                    'id' => (int)$customer['id'],
                    'name' => $customer['username'],
                    'identifier' => $customer['identifier'],
                    'email' => $customer['email'],
                    'phone' => $customer['phone'],
                    'createdAt' => strtotime($customer['created_at']) * 1000,
                    'providers' => $customer['providers'] ? explode(',', $customer['providers']) : [],
                    'lastLoginAt' => $customer['last_login_at']
                        ? strtotime($customer['last_login_at']) * 1000
                        : null,
                ];
            }
            respond(['customers' => $customers]);
        }
        if (!in_array($method, ['POST', 'PATCH', 'DELETE'], true)) {
            header('Allow: GET, POST, PATCH, DELETE');
            respond(['error' => 'Method not allowed.'], 405);
        }

        $body = requestBody();
        $customerId = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT);
        if ($method === 'DELETE') {
            if ($customerId === false || $customerId < 1) {
                respond(['error' => 'A valid customer ID is required.'], 422);
            }
            $pdo->beginTransaction();
            try {
                $customerQuery = $pdo->prepare('SELECT * FROM accounts WHERE id = :id FOR UPDATE');
                $customerQuery->execute(['id' => $customerId]);
                $account = $customerQuery->fetch();
                if (!$account) {
                    $pdo->rollBack();
                    respond(['error' => 'Customer not found.'], 404);
                }
                $providerQuery = $pdo->prepare('SELECT * FROM account_providers WHERE account_id = :id');
                $providerQuery->execute(['id' => $customerId]);
                $providers = $providerQuery->fetchAll();
                archiveDeletedRecord($pdo, 'customer', (int)$customerId, [
                    'account' => $account,
                    'providers' => $providers,
                ]);
                $orderCheck = $pdo->prepare('SELECT id FROM customer_orders WHERE account_id = :id LIMIT 1');
                $orderCheck->execute(['id' => $customerId]);
                if ($orderCheck->fetch()) {
                    $pdo->rollBack();
                    respond(['error' => 'This customer has order history and cannot be deleted.'], 409);
                }
                $delete = $pdo->prepare('DELETE FROM accounts WHERE id = :id');
                $delete->execute(['id' => $customerId]);
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            respond(['ok' => true]);
        }

        $name = trim((string)($body['name'] ?? ''));
        $email = strtolower(trim((string)($body['email'] ?? '')));
        $phone = preg_replace('/[^\d+]/', '', trim((string)($body['phone'] ?? '')));
        $password = (string)($body['password'] ?? '');
        if ($name === '' || strlen($name) > 100 ||
            ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255)) ||
            ($phone !== '' && !preg_match('/^\+?\d{7,15}$/', $phone)) ||
            ($email === '' && $phone === '') ||
            ($method === 'POST' && strlen($password) < 8) ||
            ($method === 'PATCH' && $password !== '' && strlen($password) < 8)) {
            respond(['error' => 'Enter a name, valid email or phone, and a password of at least 8 characters for new customers.'], 422);
        }
        $identifier = $email !== '' ? $email : $phone;
        try {
            if ($method === 'POST') {
                $insert = $pdo->prepare(
                    'INSERT INTO accounts (username, identifier, email, phone, password_hash)
                     VALUES (:name, :identifier, :email, :phone, :password_hash)'
                );
                $insert->execute([
                    'name' => $name,
                    'identifier' => $identifier,
                    'email' => $email,
                    'phone' => $phone,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ]);
                respond(['ok' => true, 'id' => (int)$pdo->lastInsertId()], 201);
            }
            if ($customerId === false || $customerId < 1) {
                respond(['error' => 'A valid customer ID is required.'], 422);
            }
            if ($password !== '') {
                $update = $pdo->prepare(
                    'UPDATE accounts
                     SET username = :name, identifier = :identifier, email = :email,
                         phone = :phone, password_hash = :password_hash
                     WHERE id = :id'
                );
                $update->execute([
                    'name' => $name,
                    'identifier' => $identifier,
                    'email' => $email,
                    'phone' => $phone,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'id' => $customerId,
                ]);
            } else {
                $update = $pdo->prepare(
                    'UPDATE accounts
                     SET username = :name, identifier = :identifier, email = :email,
                         phone = :phone
                     WHERE id = :id'
                );
                $update->execute([
                    'name' => $name,
                    'identifier' => $identifier,
                    'email' => $email,
                    'phone' => $phone,
                    'id' => $customerId,
                ]);
            }
            if ($update->rowCount() === 0) {
                $check = $pdo->prepare('SELECT id FROM accounts WHERE id = :id');
                $check->execute(['id' => $customerId]);
                if (!$check->fetch()) {
                    respond(['error' => 'Customer not found.'], 404);
                }
            }
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                respond(['error' => 'That email or phone number is already assigned to another customer.'], 409);
            }
            throw $exception;
        }
        respond(['ok' => true, 'id' => $customerId]);
    }

    if ($action === 'admin-orders') {
        requireAdmin();
        $method = $_SERVER['REQUEST_METHOD'];
        if ($method === 'GET') {
            $query = $pdo->query(
                'SELECT o.*, a.identifier, a.email, a.phone, a.username
                 FROM customer_orders o
                 JOIN accounts a ON a.id = o.account_id
                 ORDER BY o.created_at DESC'
            );
            $orders = [];
            foreach ($query->fetchAll() as $row) {
                $orders[] = [
                    'id' => $row['order_code'],
                    'items' => json_decode($row['items'], true) ?: [],
                    'subtotal' => (float)$row['subtotal'],
                    'deliveryFee' => (float)$row['delivery_fee'],
                    'total' => (float)$row['total'],
                    'fulfillment' => $row['fulfillment'],
                    'payment' => $row['payment'],
                    'status' => $row['status'],
                    'customerIdentifier' => $row['identifier'],
                    'customerName' => $row['username'],
                    'customerEmail' => $row['email'],
                    'customerPhone' => $row['phone'],
                    'createdAt' => strtotime($row['created_at']) * 1000,
                    'date' => $row['created_at'],
                ];
            }
            respond(['orders' => $orders]);
        }

        if (!in_array($method, ['PATCH', 'DELETE'], true)) {
            header('Allow: GET, PATCH, DELETE');
            respond(['error' => 'Method not allowed.'], 405);
        }
        $body = requestBody();
        $orderCode = trim((string)($body['id'] ?? ''));
        if ($method === 'DELETE') {
            if ($orderCode === '') {
                respond(['error' => 'A valid order ID is required.'], 422);
            }
            $pdo->beginTransaction();
            try {
                $orderQuery = $pdo->prepare(
                    'SELECT * FROM customer_orders WHERE order_code = :order_code FOR UPDATE'
                );
                $orderQuery->execute(['order_code' => $orderCode]);
                $order = $orderQuery->fetch();
                if (!$order) {
                    $pdo->rollBack();
                    respond(['error' => 'Order not found.'], 404);
                }
                $items = json_decode((string)$order['items'], true);
                if (!is_array($items)) {
                    $pdo->rollBack();
                    respond(['error' => 'The order items could not be read, so this order was not deleted.'], 409);
                }
                archiveDeletedRecord($pdo, 'order', (int)$order['id'], $order);
                foreach ($items as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $productId = filter_var($item['productId'] ?? $item['id'] ?? null, FILTER_VALIDATE_INT);
                    $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
                    if ($productId === false || $productId < 1 || $quantity === false || $quantity < 1) {
                        $pdo->rollBack();
                        respond(['error' => 'An order item has no valid product reference; this order was not deleted.'], 409);
                    }
                    $restock = $pdo->prepare(
                        'UPDATE products SET stock_quantity = LEAST(4294967295, stock_quantity + :quantity)
                         WHERE product_id = :product_id'
                    );
                    $restock->execute(['quantity' => $quantity, 'product_id' => $productId]);
                }
                $delete = $pdo->prepare('DELETE FROM customer_orders WHERE id = :id');
                $delete->execute(['id' => (int)$order['id']]);
                $pdo->commit();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
            respond(['ok' => true, 'id' => $orderCode]);
        }

        $status = (string)($body['status'] ?? '');
        if ($orderCode === '' || !in_array($status, ['Pending', 'Preparing', 'Ready', 'Completed'], true)) {
            respond(['error' => 'The order status update is invalid.'], 422);
        }
        $update = $pdo->prepare(
            'UPDATE customer_orders SET status = :status WHERE order_code = :order_code'
        );
        $update->execute(['status' => $status, 'order_code' => $orderCode]);
        if ($update->rowCount() === 0) {
            $check = $pdo->prepare('SELECT id FROM customer_orders WHERE order_code = :order_code');
            $check->execute(['order_code' => $orderCode]);
            if (!$check->fetch()) {
                respond(['error' => 'Order not found.'], 404);
            }
        }
        respond(['ok' => true, 'id' => $orderCode, 'status' => $status]);
    }

    if ($action === 'orders') {
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            if (!isset($_SESSION['account_id'])) {
                respond(['error' => 'Log in to view your orders.'], 401);
            }

            $query = $pdo->prepare(
                'SELECT o.*, a.identifier, a.email, a.phone, a.username
                 FROM customer_orders o JOIN accounts a ON a.id = o.account_id
                 WHERE o.account_id = :account_id ORDER BY o.created_at DESC'
            );
            $query->execute(['account_id' => (int)$_SESSION['account_id']]);
            $rows = $query->fetchAll();
            $orders = [];

            foreach ($rows as $row) {
                $orders[] = [
                    'id' => $row['order_code'],
                    'items' => json_decode($row['items'], true) ?: [],
                    'subtotal' => (float)$row['subtotal'],
                    'deliveryFee' => (float)$row['delivery_fee'],
                    'total' => (float)$row['total'],
                    'fulfillment' => $row['fulfillment'],
                    'payment' => $row['payment'],
                    'status' => $row['status'],
                    'customerIdentifier' => $row['identifier'] ?? $row['customer_identifier'],
                    'customerName' => $row['username'] ?? $row['customer_name'],
                    'customerEmail' => $row['email'] ?? $row['customer_email'],
                    'customerPhone' => $row['phone'] ?? $row['customer_phone'],
                    'createdAt' => strtotime($row['created_at']) * 1000,
                    'date' => $row['created_at'],
                ];
            }
            respond(['orders' => $orders]);
        }

        requireMethod('POST');
        if (!isset($_SESSION['account_id'])) {
            respond(['error' => 'Log in before placing an order.'], 401);
        }

        $body = requestBody();
        $items = $body['items'] ?? null;
        $fulfillment = (string)($body['fulfillment'] ?? '');
        $payment = (string)($body['payment'] ?? '');
        if (!is_array($items) || count($items) < 1 || count($items) > 100 ||
            !in_array($fulfillment, ['Pickup', 'Delivery'], true) ||
            !in_array($payment, ['Cash', 'GCash'], true)) {
            respond(['error' => 'The order details are invalid.'], 422);
        }

        $requestedItems = [];
        $requestedQuantities = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                respond(['error' => 'An order item is invalid.'], 422);
            }
            $productId = filter_var($item['productId'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
            if ($productId === false || $productId < 1 ||
                $quantity === false || $quantity < 1 || $quantity > 99) {
                respond(['error' => 'Each order item must have a valid product and quantity.'], 422);
            }
            $size = trim((string)($item['size'] ?? ''));
            $sugar = trim((string)($item['sugar'] ?? ''));
            $ice = trim((string)($item['ice'] ?? ''));
            if (($size !== '' || $sugar !== '' || $ice !== '') &&
                (!in_array($size, ['Small', 'Medium', 'Large'], true) ||
                 !in_array($sugar, ['0%', '25%', '50%', '75%', '100%'], true) ||
                 !in_array($ice, ['Less Ice', 'Regular Ice', 'No Ice'], true))) {
                respond(['error' => 'The drink customization is invalid.'], 422);
            }
            $requestedItems[] = [
                'productId' => $productId,
                'quantity' => $quantity,
                'size' => $size,
                'sugar' => $sugar,
                'ice' => $ice,
            ];
            $requestedQuantities[$productId] = ($requestedQuantities[$productId] ?? 0) + $quantity;
        }

        $pdo->beginTransaction();
        try {
            $productQuery = $pdo->prepare(
                'SELECT product_id, product_name, price, status, image_path, image_data,
                        menu_group, offer_type, stock_quantity
                 FROM products WHERE product_id = :product_id FOR UPDATE'
            );
            $lockedProducts = [];
            $productIds = array_keys($requestedQuantities);
            sort($productIds, SORT_NUMERIC);
            foreach ($productIds as $productId) {
                $requestedQuantity = $requestedQuantities[$productId];
                $productQuery->execute(['product_id' => $productId]);
                $product = $productQuery->fetch();
                if (!$product) {
                    $pdo->rollBack();
                    respond(['error' => 'A menu item in your cart no longer exists. Refresh the menu and try again.'], 409);
                }
                if ($product['status'] !== 'Available' || (int)$product['stock_quantity'] < $requestedQuantity) {
                    $pdo->rollBack();
                    respond([
                        'error' => $product['product_name'] . ' does not have enough stock. Please update your cart.',
                    ], 409);
                }
                $lockedProducts[$productId] = $product;
            }

            $orderItems = [];
            $subtotal = 0.0;
            foreach ($requestedItems as $requestedItem) {
                $product = $lockedProducts[$requestedItem['productId']];
                $price = (float)$product['price'];
                if ($requestedItem['size'] !== '') {
                    if ($product['menu_group'] !== 'Milk Tea' || $product['offer_type'] !== 'regular') {
                        $pdo->rollBack();
                        respond(['error' => 'Only regular milk tea items can use drink customizations.'], 422);
                    }
                    $sizeAdjustment = [
                        'Small' => -5.0,
                        'Medium' => 0.0,
                        'Large' => 10.0,
                    ];
                    $price += $sizeAdjustment[$requestedItem['size']];
                    if ($price <= 0) {
                        $pdo->rollBack();
                        respond(['error' => 'This drink price cannot support the selected size.'], 422);
                    }
                }
                $subtotal += $price * $requestedItem['quantity'];
                $orderItem = [
                    'id' => (int)$product['product_id'],
                    'productId' => (int)$product['product_id'],
                    'name' => (string)$product['product_name'],
                    'price' => $price,
                    'quantity' => $requestedItem['quantity'],
                    'image' => (string)$product['image_path'],
                    'imageData' => (string)($product['image_data'] ?? ''),
                ];
                if ($requestedItem['size'] !== '') {
                    $orderItem['size'] = $requestedItem['size'];
                    $orderItem['sugar'] = $requestedItem['sugar'];
                    $orderItem['ice'] = $requestedItem['ice'];
                }
                $orderItems[] = $orderItem;
            }
            $deliveryFee = $fulfillment === 'Delivery' ? 30.0 : 0.0;
            $orderCode = 'PT-' . strtoupper(bin2hex(random_bytes(5)));
            $accountId = (int)$_SESSION['account_id'];
            $insert = $pdo->prepare(
                'INSERT INTO customer_orders
                 (order_code, account_id, items, subtotal, delivery_fee, total, fulfillment, payment, status)
                 VALUES (:order_code, :account_id, :items, :subtotal, :delivery_fee, :total, :fulfillment, :payment, "Pending")'
            );
            $insert->execute([
                'order_code' => $orderCode,
                'account_id' => $accountId,
                'items' => json_encode($orderItems, JSON_UNESCAPED_SLASHES),
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'total' => $subtotal + $deliveryFee,
                'fulfillment' => $fulfillment,
                'payment' => $payment,
            ]);
            $deduct = $pdo->prepare(
                'UPDATE products SET stock_quantity = stock_quantity - :quantity
                 WHERE product_id = :product_id AND stock_quantity >= :available_quantity'
            );
            foreach ($requestedQuantities as $productId => $requestedQuantity) {
                $deduct->execute([
                    'quantity' => $requestedQuantity,
                    'product_id' => $productId,
                    'available_quantity' => $requestedQuantity,
                ]);
                if ($deduct->rowCount() !== 1) {
                    throw new RuntimeException('Product stock changed during order checkout.');
                }
            }
            $pdo->commit();
            $_SESSION['cart'] = [];
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        $customerQuery = $pdo->prepare(
            'SELECT username, identifier, email, phone FROM accounts WHERE id = :account_id'
        );
        $customerQuery->execute(['account_id' => $accountId]);
        $customer = $customerQuery->fetch();
        respond(['order' => [
            'id' => $orderCode,
            'items' => $orderItems,
            'subtotal' => $subtotal,
            'deliveryFee' => $deliveryFee,
            'total' => $subtotal + $deliveryFee,
            'fulfillment' => $fulfillment,
            'payment' => $payment,
            'status' => 'Pending',
            'customerIdentifier' => $customer['identifier'] ?? '',
            'customerName' => $customer['username'] ?? '',
            'customerEmail' => $customer['email'] ?? '',
            'customerPhone' => $customer['phone'] ?? '',
            'createdAt' => (int)(microtime(true) * 1000),
            'date' => date(DATE_ATOM),
        ]], 201);
    }

    if ($action === 'logout') {
        requireMethod('POST');
        $_SESSION = [];
        session_destroy();
        respond(['ok' => true]);
    }

    if ($action === 'admin-logout') {
        requireMethod('POST');
        requireAdmin();
        $_SESSION = [];
        session_destroy();
        respond(['ok' => true]);
    }

    respond(['error' => 'Unknown API action.'], 404);
} catch (Throwable $exception) {
    error_log('PaTealawa API error: ' . $exception->getMessage());
    respond(['error' => 'The server could not complete this request. Check the PHP error log.'], 500);
}
