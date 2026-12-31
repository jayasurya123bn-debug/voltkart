<?php
/**
 * VoltKart - Printable Tax Invoice
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$user = require_login();
$pdo = get_db();
$orderNum = trim((string)($_GET['order'] ?? ''));

$stmt = $pdo->prepare('SELECT * FROM orders WHERE order_number = ? LIMIT 1');
$stmt->execute([$orderNum]);
$order = $stmt->fetch();

if (!$order || ($user['role'] !== 'admin' && (int)$order['user_id'] !== (int)$user['id'])) {
    http_response_code(404);
    die('Invoice not found.');
}

$iStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$iStmt->execute([(int)$order['id']]);
$items = $iStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Invoice <?= e($order['order_number']) ?> · VoltKart</title>
  <style>
    body{font-family:system-ui,-apple-system,sans-serif;background:#f1f5f9;color:#0f172a;margin:0;padding:30px}
    .sheet{max-width:760px;margin:0 auto;background:#fff;padding:36px;border-radius:12px;box-shadow:0 12px 32px rgba(15,23,42,.08)}
    .row{display:flex;justify-content:space-between;align-items:flex-start;gap:20px;flex-wrap:wrap}
    h1{margin:0;font-size:24px;color:#0284c7}
    table{width:100%;border-collapse:collapse;margin:24px 0}
    th,td{padding:11px 10px;border-bottom:1px solid #e2e8f0;text-align:left;font-size:13.5px}
    th{background:#f8fafc;color:#475569;font-size:12px;text-transform:uppercase}
    .num{text-align:right;font-family:monospace}
    .totals{margin-left:auto;width:280px}
    .totals td{border:none;padding:5px 8px}
    .totals .grand{border-top:2px solid #0f172a;font-size:16px;font-weight:800;padding-top:10px}
    .btn{background:#0284c7;color:#fff;border:none;padding:10px 18px;border-radius:8px;cursor:pointer;font-weight:600}
    @media print{.no-print{display:none}body{background:#fff;padding:0}.sheet{box-shadow:none;padding:12px}}
  </style>
</head>
<body>
  <div class="sheet">
    <div class="row">
      <div>
        <h1>VoltKart</h1>
        <p style="margin:4px 0;font-size:13px;color:#475569">ECE &amp; EEE Engineering Components Store<br>Innovation Lab Hub, Chennai · support@voltkart.edu</p>
      </div>
      <div style="text-align:right">
        <strong style="font-size:16px">TAX INVOICE</strong><br>
        <span style="font-family:monospace;color:#0284c7;font-weight:700"><?= e($order['order_number']) ?></span><br>
        <small style="color:#64748b">Date: <?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></small><br>
        <button class="btn no-print" style="margin-top:10px" onclick="window.print()">Print / Save PDF</button>
      </div>
    </div>

    <hr style="border:none;border-top:1px solid #e2e8f0;margin:20px 0">

    <div class="row" style="font-size:13.5px">
      <div>
        <strong>Billed &amp; Shipped To:</strong><br>
        <?= e($order['shipping_name']) ?><br>
        <?= e($order['shipping_address']) ?><br>
        <?= e($order['shipping_city']) ?>, <?= e($order['shipping_state']) ?> - <?= e($order['shipping_pincode']) ?><br>
        Phone: <?= e($order['shipping_phone']) ?>
      </div>
      <div style="text-align:right">
        <strong>Payment Details:</strong><br>
        Method: <?= e($order['payment_method']) ?><br>
        Status: <?= e($order['payment_status']) ?><br>
        Ref: <span style="font-family:monospace"><?= e($order['payment_ref'] ?: 'N/A') ?></span>
      </div>
    </div>

    <table>
      <thead>
        <tr><th>SKU</th><th>Component</th><th class="num">Qty</th><th class="num">Rate</th><th class="num">Amount</th></tr>
      </thead>
      <tbody>
        <?php foreach ($items as $it): ?>
          <tr>
            <td style="font-family:monospace;font-size:12px"><?= e($it['product_sku']) ?></td>
            <td><?= e($it['product_name']) ?></td>
            <td class="num"><?= (int)$it['quantity'] ?></td>
            <td class="num"><?= inr($it['unit_price']) ?></td>
            <td class="num"><?= inr($it['line_total']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <table class="totals">
      <tr><td>Subtotal</td><td class="num"><?= inr($order['subtotal']) ?></td></tr>
      <?php if ((float)$order['discount_amount'] > 0): ?>
        <tr><td>Discount (<?= e($order['coupon_code']) ?>)</td><td class="num">−<?= inr($order['discount_amount']) ?></td></tr>
      <?php endif; ?>
      <tr><td>Shipping</td><td class="num"><?= (float)$order['shipping_fee'] == 0 ? 'FREE' : inr($order['shipping_fee']) ?></td></tr>
      <tr><td>GST (18%)</td><td class="num"><?= inr($order['gst_amount']) ?></td></tr>
      <tr class="grand"><td>Total</td><td class="num"><?= inr($order['total_amount']) ?></td></tr>
    </table>

    <p style="font-size:12px;color:#64748b;margin-top:32px;text-align:center">This is a computer-generated student demo invoice issued by VoltKart.</p>
  </div>
</body>
</html>
