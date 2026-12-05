<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';

session_set_cookie_params([
    'httponly' => true,
    'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'samesite' => 'Lax',
]);
session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

function respond(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function body(): array
{
    $raw = file_get_contents('php://input') ?: '';
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $_POST;
}

function requireMethod(string $method): void
{
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        header('Allow: ' . $method);
        respond(['error' => 'Method not allowed'], 405);
    }
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function requireCsrf(array $data): void
{
    if (!hash_equals(csrfToken(), (string)($data['csrf'] ?? ''))) {
        respond(['error' => 'Invalid security token'], 419);
    }
}

function currentUser(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function requireUser(): array
{
    $user = currentUser();
    if (!$user) respond(['error' => 'Authentication required'], 401);
    return $user;
}

function logAction(PDO $pdo, ?int $userId, string $action, ?string $type = null, ?string $id = null): void
{
    $stmt = $pdo->prepare('INSERT INTO audit_logs (user_id, action, entity_type, entity_id, ip_address) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $action, $type, $id, $_SERVER['REMOTE_ADDR'] ?? null]);
}

$action = (string)($_GET['action'] ?? 'menu');
$pdo = null;
try {
    $pdo = database();
    $data = body();

    if ($action === 'csrf') {
        respond(['csrf' => csrfToken()]);
    }

    if ($action === 'menu') {
        requireMethod('GET');
        $items = $pdo->query('SELECT id, name, slug, description, image_path, price, is_available FROM menu_items WHERE is_available = 1 ORDER BY name')->fetchAll();
        respond(['items' => $items]);
    }

    if ($action === 'register') {
        requireMethod('POST');
        requireCsrf($data);
        $name = trim((string)($data['name'] ?? ''));
        $email = strtolower(trim((string)($data['email'] ?? '')));
        $password = (string)($data['password'] ?? '');
        if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            respond(['error' => 'Use a valid name, email, and password of at least 8 characters.'], 422);
        }
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
        try { $stmt->execute([$name, $email, password_hash($password, PASSWORD_ARGON2ID)]); }
        catch (PDOException $exception) { respond(['error' => 'An account with that email already exists.'], 409); }
        $id = (int)$pdo->lastInsertId();
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $id, 'name' => $name, 'email' => $email, 'role' => 'customer'];
        logAction($pdo, $id, 'register', 'user', (string)$id);
        respond(['user' => $_SESSION['user'], 'csrf' => csrfToken()], 201);
    }

    if ($action === 'login') {
        requireMethod('POST');
        requireCsrf($data);
        $email = strtolower(trim((string)($data['email'] ?? '')));
        $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $account = $stmt->fetch();
        if (!$account || !password_verify((string)($data['password'] ?? ''), $account['password_hash'])) respond(['error' => 'Email or password is incorrect.'], 401);
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$account['id'], 'name' => $account['name'], 'email' => $account['email'], 'role' => $account['role']];
        logAction($pdo, (int)$account['id'], 'login', 'user', (string)$account['id']);
        respond(['user' => $_SESSION['user'], 'csrf' => csrfToken()]);
    }

    if ($action === 'logout') {
        requireMethod('POST');
        requireCsrf($data);
        $user = currentUser();
        if ($user) logAction($pdo, (int)$user['id'], 'logout', 'user', (string)$user['id']);
        $_SESSION = [];
        session_destroy();
        respond(['ok' => true]);
    }

    if ($action === 'me') {
        requireMethod('GET');
        respond(['user' => currentUser(), 'csrf' => csrfToken()]);
    }

    if ($action === 'orders') {
        requireMethod('GET');
        $user = requireUser();
        $stmt = $pdo->prepare('SELECT id, status, total_amount, delivery_address, created_at, updated_at FROM orders WHERE user_id = ? ORDER BY created_at DESC');
        $stmt->execute([$user['id']]);
        respond(['orders' => $stmt->fetchAll()]);
    }

    if ($action === 'order') {
        requireMethod('POST');
        requireCsrf($data);
        $user = requireUser();
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];
        $address = trim((string)($data['delivery_address'] ?? ''));
        if (!$items || strlen($address) < 10) respond(['error' => 'Add items and a complete delivery address.'], 422);
        $pdo->beginTransaction();
        $total = 0.0; $prepared = [];
        $lookup = $pdo->prepare('SELECT id, name, price FROM menu_items WHERE id = ? AND is_available = 1');
        foreach ($items as $item) {
            $menuId = (int)($item['menu_item_id'] ?? 0); $quantity = max(1, min(20, (int)($item['quantity'] ?? 1)));
            $lookup->execute([$menuId]); $menu = $lookup->fetch();
            if (!$menu) { $pdo->rollBack(); respond(['error' => 'One of the selected meals is unavailable.'], 409); }
            $line = (float)$menu['price'] * $quantity; $total += $line; $prepared[] = [$menu, $quantity, $line];
        }
        $order = $pdo->prepare('INSERT INTO orders (user_id, customer_name, customer_email, customer_phone, delivery_address, status, total_amount) VALUES (?, ?, ?, ?, ?, \'pending\', ?)');
        $order->execute([$user['id'], $user['name'], $user['email'], $data['phone'] ?? null, $address, $total + 1000]);
        $orderId = (int)$pdo->lastInsertId();
        $line = $pdo->prepare('INSERT INTO order_items (order_id, menu_item_id, item_name, unit_price, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?)');
        foreach ($prepared as [$menu, $quantity, $lineTotal]) $line->execute([$orderId, $menu['id'], $menu['name'], $menu['price'], $quantity, $lineTotal]);
        $event = $pdo->prepare('INSERT INTO order_events (order_id, status, note) VALUES (?, \'pending\', \'Order received\')'); $event->execute([$orderId]);
        $pdo->commit(); logAction($pdo, (int)$user['id'], 'create_order', 'order', (string)$orderId);
        respond(['order_id' => $orderId, 'status' => 'pending', 'total_amount' => $total + 1000], 201);
    }

    if ($action === 'contact') {
        requireMethod('POST'); requireCsrf($data);
        $name = trim((string)($data['name'] ?? '')); $email = strtolower(trim((string)($data['email'] ?? ''))); $message = trim((string)($data['message'] ?? ''));
        if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($message) < 10) respond(['error' => 'Please complete the contact form.'], 422);
        $stmt = $pdo->prepare('INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)'); $stmt->execute([$name, $email, $message]);
        respond(['ok' => true]);
    }

    respond(['error' => 'Unknown action'], 404);
} catch (Throwable $exception) {
    if ($pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    error_log($exception->getMessage());
    respond(['error' => 'The service is temporarily unavailable.'], 500);
}
