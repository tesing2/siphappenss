<?php
session_start();
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

$pdo    = getDB();
$action = $_POST['action'] ?? '';

if ($action === 'register') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username  = trim($_POST['username']  ?? '');
    $password  = $_POST['password']       ?? '';
    $confirm   = $_POST['confirm']        ?? '';

    if (!$full_name || !$username || !$password) {
        echo json_encode(['success' => false, 'message' => 'All fields are required.']);
        exit;
    }
    if ($password !== $confirm) {
        echo json_encode(['success' => false, 'message' => 'Passwords do not match.']);
        exit;
    }

    $chk = $pdo->prepare('SELECT id FROM users WHERE username = ?');
    $chk->execute([$username]);
    if ($chk->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Username already taken.']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $pdo->prepare('INSERT INTO users (full_name, username, password) VALUES (?, ?, ?)')
        ->execute([$full_name, $username, $hash]);

    echo json_encode(['success' => true, 'message' => 'Registered! You can now log in.']);
    exit;
}

if ($action === 'login') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password']      ?? '';

    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];

        echo json_encode(['success' => true, 'full_name' => $user['full_name']]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid username or password.']);
    }
    exit;
}

if ($action === 'logout') {
    session_destroy();
    echo json_encode(['success' => true]);
    exit;
}

if ($action === 'order') {
    $menu_item_id   = (int)   ($_POST['menu_item_id']   ?? 0);
    $quantity       = (int)   ($_POST['quantity']       ?? 1);
    $payment_method = trim(   $_POST['payment_method']  ?? '');
    $customer_name  = trim(   $_POST['customer_name']   ?? 'Guest');
    $user_id        = $_SESSION['user_id'] ?? null;

    if (!$menu_item_id || !$payment_method) {
        echo json_encode(['success' => false, 'message' => 'Please complete all order fields.']);
        exit;
    }

    $stmt = $pdo->prepare('SELECT price, name FROM menu_items WHERE id = ?');
    $stmt->execute([$menu_item_id]);
    $item = $stmt->fetch();

    if (!$item) {
        echo json_encode(['success' => false, 'message' => 'Item not found.']);
        exit;
    }

    $total = $item['price'] * $quantity;

    $pdo->prepare('
        INSERT INTO orders (user_id, customer_name, menu_item_id, quantity, payment_method, total_price)
        VALUES (?, ?, ?, ?, ?, ?)
    ')->execute([$user_id, $customer_name, $menu_item_id, $quantity, $payment_method, $total]);

    echo json_encode([
        'success' => true,
        'message' => 'Order placed successfully!',
        'total'   => number_format($total, 2)
    ]);
    exit;
}

if ($action === 'cancel_order') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Not logged in.']);
        exit;
    }

    $order_id = (int) ($_POST['order_id'] ?? 0);
    $user_id  = (int) $_SESSION['user_id'];

    $stmt = $pdo->prepare('SELECT id, status, created_at, user_id FROM orders WHERE id = ?');
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();

    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order not found.']);
        exit;
    }

    if ((int)$order['user_id'] !== $user_id) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
        exit;
    }

    if ($order['status'] !== 'Pending') {
        echo json_encode(['success' => false, 'message' => 'Only pending orders can be cancelled.']);
        exit;
    }

    $secondsAgo = time() - strtotime($order['created_at']);
    if ($secondsAgo >= 300) {
        echo json_encode(['success' => false, 'message' => 'The 5-minute cancel window has passed.']);
        exit;
    }

    $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')
        ->execute(['Cancelled', $order_id]);

    echo json_encode(['success' => true, 'message' => 'Order cancelled.']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
