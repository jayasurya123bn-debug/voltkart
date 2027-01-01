<?php
/**
 * VoltKart - Student Product Reviews API
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

require_csrf_json();
$user = require_login(true);
$input = get_json_input();

$productId = (int)($input['product_id'] ?? 0);
$rating = max(1, min(5, (int)($input['rating'] ?? 5)));
$title = trim((string)($input['title'] ?? ''));
$comment = trim((string)($input['comment'] ?? ''));

if ($productId <= 0 || $title === '' || mb_strlen($comment) < 8) {
    json_response(['ok' => false, 'error' => 'Please enter a review title and at least a short comment.'], 422);
}

$pdo = get_db();
$exists = $pdo->prepare('SELECT id FROM products WHERE id = ? AND is_active = 1 LIMIT 1');
$exists->execute([$productId]);
if (!$exists->fetchColumn()) {
    json_response(['ok' => false, 'error' => 'Product not found.'], 404);
}

// Mark verified if user ordered this item
$ver = $pdo->prepare('SELECT COUNT(*) FROM order_items oi JOIN orders o ON o.id = oi.order_id WHERE o.user_id = ? AND oi.product_id = ?');
$ver->execute([(int)$user['id'], $productId]);
$isVerified = ((int)$ver->fetchColumn() > 0) ? 1 : 0;

$existingRev = $pdo->prepare('SELECT id FROM reviews WHERE product_id = ? AND user_id = ? LIMIT 1');
$existingRev->execute([$productId, (int)$user['id']]);
$revId = (int)($existingRev->fetchColumn() ?: 0);

if ($revId > 0) {
    $upd = $pdo->prepare('UPDATE reviews SET rating = ?, title = ?, comment = ?, is_verified = ? WHERE id = ?');
    $upd->execute([
        $rating,
        mb_substr($title, 0, 120),
        mb_substr($comment, 0, 1200),
        $isVerified,
        $revId,
    ]);
} else {
    $ins = $pdo->prepare('INSERT INTO reviews (product_id, user_id, rating, title, comment, is_verified) VALUES (?, ?, ?, ?, ?, ?)');
    $ins->execute([
        $productId,
        (int)$user['id'],
        $rating,
        mb_substr($title, 0, 120),
        mb_substr($comment, 0, 1200),
        $isVerified,
    ]);
}

// Update aggregate rating on product
$agg = $pdo->prepare('SELECT ROUND(AVG(rating), 2) AS avg_r, COUNT(*) AS cnt FROM reviews WHERE product_id = ?');
$agg->execute([$productId]);
$stats = $agg->fetch();
if ($stats) {
    $pdo->prepare('UPDATE products SET rating_avg = ?, rating_count = ? WHERE id = ?')
        ->execute([(float)$stats['avg_r'], (int)$stats['cnt'], $productId]);
}

json_response(['ok' => true, 'message' => 'Thanks! Your student review is live.']);
