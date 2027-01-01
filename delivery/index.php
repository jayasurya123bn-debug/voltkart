<?php
/**
 * VoltKart - Delivery Partner Portal (OTP Verification Workflow)
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';

$partner = require_role(['delivery', 'admin']);
$pdo = get_db();

if ($partner['role'] === 'admin') {
    $stmt = $pdo->query('SELECT o.*, dp.name AS partner_name FROM orders o LEFT JOIN users dp ON dp.id = o.delivery_partner_id WHERE o.status IN ("Out for Delivery","Delivered") ORDER BY FIELD(o.status, "Out for Delivery","Delivered"), o.id DESC');
    $orders = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare('SELECT o.*, dp.name AS partner_name FROM orders o LEFT JOIN users dp ON dp.id = o.delivery_partner_id WHERE o.delivery_partner_id = ? ORDER BY FIELD(o.status, "Out for Delivery","Packed","Confirmed","Order Placed","Delivered"), o.id DESC');
    $stmt->execute([(int)$partner['id']]);
    $orders = $stmt->fetchAll();
}

$outCount = 0;
$delCount = 0;
if ($orders) {
    $orderIds = array_map(static fn(array $o): int => (int)$o['id'], $orders);
    $ph = implode(',', array_fill(0, count($orderIds), '?'));
    $itemStmt = $pdo->prepare("SELECT order_id, product_name, quantity FROM order_items WHERE order_id IN ($ph)");
    $itemStmt->execute($orderIds);
    $itemsByOrder = [];
    foreach ($itemStmt->fetchAll() as $it) {
        $itemsByOrder[(int)$it['order_id']][] = $it;
    }
    foreach ($orders as &$ord) {
        $ord['items'] = $itemsByOrder[(int)$ord['id']] ?? [];
        if ($ord['status'] === 'Out for Delivery') $outCount++;
        if ($ord['status'] === 'Delivered') $delCount++;
    }
    unset($ord);
}

$pageTitle = 'Delivery Partner Portal';
$extraScripts = ['assets/js/delivery.js'];
require __DIR__ . '/../includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <h1><?= icon_svg('truck', 24) ?> Delivery Partner Portal</h1>
        <p>Signed in as <strong><?= e($partner['name']) ?></strong> · Enter the student’s 4-digit in-app OTP to confirm handover.</p>
      </div>
      <span class="role-chip role-<?= e($partner['role']) ?>"><?= e(ucfirst($partner['role'])) ?></span>
    </div>

    <div class="kpi-grid">
      <div class="glass-card kpi-card"><span>Total Assigned</span><strong><?= count($orders) ?></strong></div>
      <div class="glass-card kpi-card"><span>Out for Delivery</span><strong class="text-cyan"><?= $outCount ?></strong></div>
      <div class="glass-card kpi-card"><span>Completed Drops</span><strong class="text-success"><?= $delCount ?></strong></div>
      <div class="glass-card kpi-card"><span>OTP Guard</span><strong style="font-size:18px;color:var(--cyan-2)">4-Digit PIN</strong></div>
    </div>

    <?php if (DEMO_MODE): ?>
      <div class="alert alert-info">
        <strong>Demo Tip:</strong> For seeded order <code class="mono">VK-2026-1001</code>, switch to the Student account (or inspect <code>orders.delivery_otp</code> in phpMyAdmin) to see the live OTP displayed in <em>My Orders</em>: <strong class="mono">4829</strong>.
      </div>
    <?php endif; ?>

    <?php if (!$orders): ?>
      <div class="glass-card empty-state">
        <div class="empty-icon">🛵</div>
        <h3>No deliveries assigned yet</h3>
        <p>Once Admin assigns an order and sets status to <strong>Out for Delivery</strong>, it will appear here with the student’s address and phone number.</p>
      </div>
    <?php else: ?>
      <?php foreach ($orders as $ord): ?>
        <article class="glass-card order-card" data-delivery-card="<?= (int)$ord['id'] ?>">
          <div class="order-head">
            <div>
              <div class="order-id"><?= e($ord['order_number']) ?></div>
              <small class="muted">
                <?= e($ord['payment_method']) ?> ·
                <?php if ($ord['payment_method'] === 'COD' && $ord['payment_status'] !== 'Paid'): ?>
                  <strong class="text-warning">Collect <?= inr($ord['total_amount']) ?> Cash</strong>
                <?php else: ?>
                  <span class="text-success">Prepaid (<?= inr($ord['total_amount']) ?>)</span>
                <?php endif; ?>
                <?php if ($partner['role'] === 'admin' && !empty($ord['partner_name'])): ?>
                  · Partner: <?= e($ord['partner_name']) ?>
                <?php endif; ?>
              </small>
            </div>
            <span class="badge <?= e(status_badge_class($ord['status'])) ?>"><?= e($ord['status']) ?></span>
          </div>

          <div class="form-row" style="gap:16px">
            <div>
              <small class="mono muted" style="text-transform:uppercase;letter-spacing:0.06em">Student &amp; Delivery Address</small>
              <p style="margin:6px 0 4px;font-size:15px"><strong><?= e($ord['shipping_name']) ?></strong></p>
              <p style="margin:0 0 8px;color:var(--text-1);font-size:13.5px">
                <?= e($ord['shipping_address']) ?><br>
                <?= e($ord['shipping_city']) ?>, <?= e($ord['shipping_state']) ?> — <span class="mono"><?= e($ord['shipping_pincode']) ?></span>
              </p>
              <a href="tel:<?= e($ord['shipping_phone']) ?>" class="btn btn-secondary btn-sm">
                <?= icon_svg('phone', 14) ?> Call <?= e($ord['shipping_phone']) ?>
              </a>
            </div>
            <div>
              <small class="mono muted" style="text-transform:uppercase;letter-spacing:0.06em">Package Contents</small>
              <ul style="margin:6px 0 0;padding-left:18px;color:var(--text-1);font-size:13.5px">
                <?php foreach ($ord['items'] as $it): ?>
                  <li><strong><?= (int)$it['quantity'] ?>×</strong> <?= e($it['product_name']) ?></li>
                <?php endforeach; ?>
              </ul>
              <?php if (!empty($ord['notes'])): ?>
                <p class="muted" style="font-size:12.5px;margin:8px 0 0">Note: <?= e($ord['notes']) ?></p>
              <?php endif; ?>
            </div>
          </div>

          <?php if ($ord['status'] === 'Out for Delivery'): ?>
            <form class="otp-verify-form" data-otp-form="<?= (int)$ord['id'] ?>">
              <div style="flex:1;min-width:190px">
                <strong style="display:block;font-size:13.5px"><?= icon_svg('key', 14) ?> Verify Student Delivery OTP</strong>
                <small class="muted">Ask student to read the 4-digit PIN inside their <em>My Orders</em> page.</small>
              </div>
              <div class="pin-inputs" aria-label="4-digit OTP input">
                <input type="text" inputmode="numeric" maxlength="1" class="pin-box" aria-label="OTP digit 1" required>
                <input type="text" inputmode="numeric" maxlength="1" class="pin-box" aria-label="OTP digit 2" required>
                <input type="text" inputmode="numeric" maxlength="1" class="pin-box" aria-label="OTP digit 3" required>
                <input type="text" inputmode="numeric" maxlength="1" class="pin-box" aria-label="OTP digit 4" required>
              </div>
              <button type="submit" class="btn btn-primary btn-sm">Verify &amp; Deliver</button>
              <div class="otp-feedback" style="width:100%;font-size:13px" hidden></div>
            </form>
          <?php elseif ($ord['status'] === 'Delivered'): ?>
            <div class="alert alert-success" style="margin:14px 0 0;padding:10px 14px;font-size:13px">
              ✓ Handover confirmed via OTP<?= $ord['otp_verified_at'] ? ' at ' . date('d M Y, h:i A', strtotime($ord['otp_verified_at'])) : '' ?>.
            </div>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
