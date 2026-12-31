<?php
/**
 * VoltKart - Delivery Partner 4-Digit OTP Verification API
 * Verifies exact OTP stored in MySQL orders.delivery_otp before marking Delivered.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

require_csrf_json();
$partner = require_role(['delivery', 'admin'], true);
$input = get_json_input();

$orderId = (int)($input['order_id'] ?? 0);
$otp = preg_replace('/\D+/', '', (string)($input['otp'] ?? '')) ?? '';

if ($orderId <= 0 || strlen($otp) !== 4) {
    json_response(['ok' => false, 'error' => 'Enter the exact 4-digit delivery OTP shown on the student’s My Orders screen.'], 422);
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT id, order_number, status, delivery_partner_id, delivery_otp, otp_attempts, payment_method FROM orders WHERE id = ? LIMIT 1');
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    json_response(['ok' => false, 'error' => 'Order not found.'], 404);
}

// Restrict delivery partners to their assigned orders (admins may test/override)
if ($partner['role'] === 'delivery' && (int)$order['delivery_partner_id'] !== (int)$partner['id']) {
    json_response(['ok' => false, 'error' => 'This order is not assigned to your delivery account.'], 403);
}

if ($order['status'] === 'Delivered') {
    json_response(['ok' => false, 'error' => 'This order has already been marked Delivered.'], 409);
}

if ($order['status'] !== 'Out for Delivery' || empty($order['delivery_otp'])) {
    json_response(['ok' => false, 'error' => 'No active delivery OTP exists for this order yet.'], 409);
}

if ((int)$order['otp_attempts'] >= 5) {
    json_response(['ok' => false, 'error' => 'Maximum OTP attempts reached. Ask Admin to regenerate a fresh OTP.'], 429);
}

if (!hash_equals((string)$order['delivery_otp'], $otp)) {
    $pdo->prepare('UPDATE orders SET otp_attempts = otp_attempts + 1 WHERE id = ?')->execute([$orderId]);
    $left = max(0, 4 - (int)$order['otp_attempts']);
    json_response([
        'ok' => false,
        'error' => "Incorrect OTP. Ask the student to check their My Orders page. ($left attempt" . ($left === 1 ? '' : 's') . " left)",
    ], 400);
}

// Exact match -> mark Delivered (and Paid if COD collected)
$pdo->beginTransaction();
try {
    $newPayStatus = ($order['payment_method'] === 'COD') ? 'Paid' : null;
    if ($newPayStatus) {
        $upd = $pdo->prepare('UPDATE orders SET status = "Delivered", payment_status = "Paid", otp_verified_at = NOW() WHERE id = ?');
    } else {
        $upd = $pdo->prepare('UPDATE orders SET status = "Delivered", otp_verified_at = NOW() WHERE id = ?');
    }
    $upd->execute([$orderId]);

    $hist = $pdo->prepare('INSERT INTO order_status_history (order_id, status, note, updated_by) VALUES (?, "Delivered", ?, ?)');
    $hist->execute([
        $orderId,
        'OTP verified & handed over by ' . $partner['name'] . ($newPayStatus ? ' (COD collected)' : ''),
        (int)$partner['id'],
    ]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_response(['ok' => false, 'error' => 'Failed to update delivery status.'], 500);
}

json_response([
    'ok' => true,
    'message' => 'OTP Verified! Order ' . $order['order_number'] . ' marked Delivered.',
]);
