<?php
/**
 * VoltKart - Shopping Cart JSON API (Add, Update, Remove, Summary, Guest Hydrate)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$pdo = get_db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $user = current_user();
    if (!$user) {
        // Hydrate guest cart product IDs sent as query param ?ids=1:2,3:1
        $rawIds = trim((string)($_GET['items'] ?? ''));
        $items = [];
        $subtotal = 0.0;
        if ($rawIds !== '') {
            $pairs = explode(',', $rawIds);
            $qtyMap = [];
            foreach (array_slice($pairs, 0, 30) as $pair) {
                [$pid, $qty] = array_pad(explode(':', $pair), 2, '1');
                $pid = (int)$pid;
                $qty = max(1, min(50, (int)$qty));
                if ($pid > 0) $qtyMap[$pid] = $qty;
            }
            if ($qtyMap) {
                $placeholders = implode(',', array_fill(0, count($qtyMap), '?'));
                $stmt = $pdo->prepare("SELECT p.id, p.name, p.slug, p.sku, p.price, p.mrp, p.stock,
                    (SELECT pi.image_url FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC LIMIT 1) AS image
                    FROM products p WHERE p.is_active = 1 AND p.id IN ($placeholders)");
                $stmt->execute(array_keys($qtyMap));
                foreach ($stmt->fetchAll() as $row) {
                    $q = min($qtyMap[(int)$row['id']], max(1, (int)$row['stock']));
                    $line = (float)$row['price'] * $q;
                    $subtotal += $line;
                    $items[] = [
                        'product_id' => (int)$row['id'],
                        'name' => $row['name'],
                        'slug' => $row['slug'],
                        'sku' => $row['sku'],
                        'price' => (float)$row['price'],
                        'mrp' => (float)$row['mrp'],
                        'stock' => (int)$row['stock'],
                        'image' => $row['image'] ?: 'assets/images/products/arduino-uno.jpg',
                        'quantity' => $q,
                        'line_total' => round($line, 2),
                    ];
                }
            }
        }
        $coupon = trim((string)($_GET['coupon'] ?? ''));
        json_response([
            'ok' => true,
            'items' => $items,
            'cart_count' => array_sum(array_column($items, 'quantity')),
            'totals' => calculate_totals($subtotal, $coupon),
        ]);
    }

    $stmt = $pdo->prepare('SELECT ci.product_id, ci.quantity, p.name, p.slug, p.sku, p.price, p.mrp, p.stock,
        (SELECT pi.image_url FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC LIMIT 1) AS image
        FROM cart_items ci
        JOIN products p ON p.id = ci.product_id
        WHERE ci.user_id = ? AND p.is_active = 1
        ORDER BY ci.id DESC');
    $stmt->execute([(int)$user['id']]);
    $items = [];
    $subtotal = 0.0;
    foreach ($stmt->fetchAll() as $row) {
        $line = (float)$row['price'] * (int)$row['quantity'];
        $subtotal += $line;
        $items[] = [
            'product_id' => (int)$row['product_id'],
            'name' => $row['name'],
            'slug' => $row['slug'],
            'sku' => $row['sku'],
            'price' => (float)$row['price'],
            'mrp' => (float)$row['mrp'],
            'stock' => (int)$row['stock'],
            'image' => $row['image'] ?: 'assets/images/products/arduino-uno.jpg',
            'quantity' => (int)$row['quantity'],
            'line_total' => round($line, 2),
        ];
    }
    $coupon = trim((string)($_GET['coupon'] ?? ''));
    json_response([
        'ok' => true,
        'items' => $items,
        'cart_count' => array_sum(array_column($items, 'quantity')),
        'totals' => calculate_totals($subtotal, $coupon),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

require_csrf_json();
$user = require_login(true);
$uid = (int)$user['id'];
$input = get_json_input();
$action = (string)($input['action'] ?? '');
$productId = (int)($input['product_id'] ?? 0);
$quantity = max(1, min(50, (int)($input['quantity'] ?? 1)));

if ($action === 'add') {
    $pStmt = $pdo->prepare('SELECT id, name, stock FROM products WHERE id = ? AND is_active = 1 LIMIT 1');
    $pStmt->execute([$productId]);
    $product = $pStmt->fetch();
    if (!$product) {
        json_response(['ok' => false, 'error' => 'Product not found.'], 404);
    }
    if ((int)$product['stock'] <= 0) {
        json_response(['ok' => false, 'error' => 'This component is currently out of stock.'], 409);
    }

    $curStmt = $pdo->prepare('SELECT quantity FROM cart_items WHERE user_id = ? AND product_id = ?');
    $curStmt->execute([$uid, $productId]);
    $existingQty = (int)($curStmt->fetchColumn() ?: 0);
    $newQty = min((int)$product['stock'], $existingQty + $quantity);

    $up = $pdo->prepare('INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?, ?, ?)
                         ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)');
    $up->execute([$uid, $productId, $newQty]);

    json_response([
        'ok' => true,
        'message' => 'Added to cart: ' . mb_strimwidth((string)$product['name'], 0, 32, '…'),
        'cart_count' => get_cart_count(),
    ]);
}

if ($action === 'update') {
    $pStmt = $pdo->prepare('SELECT stock FROM products WHERE id = ? LIMIT 1');
    $pStmt->execute([$productId]);
    $stock = (int)$pStmt->fetchColumn();
    if ($stock <= 0) {
        $pdo->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_id = ?')->execute([$uid, $productId]);
        json_response(['ok' => false, 'error' => 'Item went out of stock and was removed.'], 409);
    }
    $clamped = max(1, min($stock, $quantity));
    $pdo->prepare('UPDATE cart_items SET quantity = ? WHERE user_id = ? AND product_id = ?')->execute([$clamped, $uid, $productId]);
    json_response(['ok' => true, 'quantity' => $clamped, 'cart_count' => get_cart_count()]);
}

if ($action === 'remove') {
    $pdo->prepare('DELETE FROM cart_items WHERE user_id = ? AND product_id = ?')->execute([$uid, $productId]);
    json_response(['ok' => true, 'cart_count' => get_cart_count()]);
}

if ($action === 'clear') {
    $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([$uid]);
    json_response(['ok' => true, 'cart_count' => 0]);
}

json_response(['ok' => false, 'error' => 'Unknown cart action.'], 400);
