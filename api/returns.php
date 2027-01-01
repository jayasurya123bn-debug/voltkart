<?php
/**
 * VoltKart - Return / Replacement Request Submission API
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

require_csrf_json();
$user = require_login(true);
$uid = (int)$user['id'];
$input = get_json_input();

$orderId = (int)($input['order_id'] ?? 0);
$orderItemId = (int)($input['order_item_id'] ?? 0);
$reqType = (string)($input['request_type'] ?? 'Replacement');
$reason = trim((string)($input['reason'] ?? ''));
$details = trim((string)($input['details'] ?? ''));

if (!in_array($reqType, ['Replacement', 'Return'], true)) {
    $reqType = 'Replacement';
}

if ($orderId <= 0 || $reason === '' || mb_strlen($details) < 6) {
    json_response(['ok' => false, 'error' => 'Please select a reason and describe the component issue.'], 422);
}

$pdo = get_db();
$ordStmt = $pdo->prepare('SELECT id, status FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
$ordStmt->execute([$orderId, $uid]);
$order = $ordStmt->fetch();

if (!$order) {
    json_response(['ok' => false, 'error' => 'Order not found.'], 404);
}
if ($order['status'] !== 'Delivered') {
    json_response(['ok' => false, 'error' => 'Returns are available only after an order is delivered.'], 409);
}

if ($orderItemId > 0) {
    $oiStmt = $pdo->prepare('SELECT id FROM order_items WHERE id = ? AND order_id = ? LIMIT 1');
    $oiStmt->execute([$orderItemId, $orderId]);
    if (!$oiStmt->fetchColumn()) {
        json_response(['ok' => false, 'error' => 'Selected item does not belong to this order.'], 422);
    }
}

$dupStmt = $pdo->prepare('SELECT return_number FROM returns WHERE order_id = ? AND user_id = ? AND COALESCE(order_item_id, 0) = ? AND status NOT IN ("Rejected", "Completed") LIMIT 1');
$dupStmt->execute([$orderId, $uid, $orderItemId]);
$existingRet = $dupStmt->fetchColumn();
if ($existingRet) {
    json_response(['ok' => false, 'error' => "A return request ($existingRet) is already active for this item."], 409);
}

$retNum = generate_order_number('RET');
$ins = $pdo->prepare('INSERT INTO returns (return_number, order_id, order_item_id, user_id, request_type, reason, details, status) VALUES (?, ?, ?, ?, ?, ?, ?, "Requested")');
$ins->execute([
    $retNum,
    $orderId,
    $orderItemId > 0 ? $orderItemId : null,
    $uid,
    $reqType,
    mb_substr($reason, 0, 120),
    mb_substr($details, 0, 1000),
]);

json_response([
    'ok' => true,
    'return_number' => $retNum,
    'message' => "Request $retNum submitted! Admin will review shortly.",
]);
