<?php
/**
 * VoltKart - Student My Orders, Live Status Timeline, In-App 4-Digit OTP & Return Portal
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$user = require_login();
$pdo = get_db();
$uid = (int)$user['id'];

$placedOrder = trim((string)($_GET['placed'] ?? ''));

$ordStmt = $pdo->prepare('SELECT o.*, dp.name AS partner_name, dp.phone AS partner_phone
    FROM orders o
    LEFT JOIN users dp ON dp.id = o.delivery_partner_id
    WHERE o.user_id = ?
    ORDER BY o.id DESC');
$ordStmt->execute([$uid]);
$orders = $ordStmt->fetchAll();

// Hydrate items and status history in 2 batch queries
if ($orders) {
    $orderIds = array_map(static fn(array $o): int => (int)$o['id'], $orders);
    $ph = implode(',', array_fill(0, count($orderIds), '?'));

    $itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id IN ($ph)");
    $itemsStmt->execute($orderIds);
    $itemsByOrder = [];
    foreach ($itemsStmt->fetchAll() as $it) {
        $itemsByOrder[(int)$it['order_id']][] = $it;
    }

    $histStmt = $pdo->prepare("SELECT order_id, status, note, created_at FROM order_status_history WHERE order_id IN ($ph) ORDER BY id ASC");
    $histStmt->execute($orderIds);
    $histByOrder = [];
    foreach ($histStmt->fetchAll() as $h) {
        $histByOrder[(int)$h['order_id']][] = $h;
    }

    foreach ($orders as &$ord) {
        $oid = (int)$ord['id'];
        $ord['items'] = $itemsByOrder[$oid] ?? [];
        $ord['history'] = $histByOrder[$oid] ?? [];
        $ord['history_map'] = [];
        foreach ($ord['history'] as $h) {
            $ord['history_map'][$h['status']] = $h['created_at'];
        }
    }
    unset($ord);
}

// Fetch user's return requests
$retStmt = $pdo->prepare('SELECT r.*, o.order_number, oi.product_name
    FROM returns r
    JOIN orders o ON o.id = r.order_id
    LEFT JOIN order_items oi ON oi.id = r.order_item_id
    WHERE r.user_id = ?
    ORDER BY r.id DESC');
$retStmt->execute([$uid]);
$returns = $retStmt->fetchAll();

$steps = order_steps();
$pageTitle = 'My Orders & Returns';
require __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <h1>My Orders &amp; Tracking</h1>
        <p>Live status timeline, in-app 4-digit delivery OTP, and return/replacement portal.</p>
      </div>
      <a href="<?= e(app_url('products.php')) ?>" class="btn btn-secondary btn-sm">Shop More</a>
    </div>

    <?php if ($placedOrder): ?>
      <div class="alert alert-success">
        🎉 Order <strong class="mono"><?= e($placedOrder) ?></strong> placed successfully! Once packed and marked <strong>Out for Delivery</strong>, your 4-digit OTP will appear directly below.
      </div>
    <?php endif; ?>

    <?php if (!$orders): ?>
      <div class="glass-card empty-state">
        <div class="empty-icon">📦</div>
        <h3>No orders yet</h3>
        <p>Start building your next ECE/EEE project — free shipping on orders above ₹499.</p>
        <a href="<?= e(app_url('products.php')) ?>" class="btn btn-primary">Explore Components</a>
      </div>
    <?php else: ?>
      <?php foreach ($orders as $ord):
        $stepIdx = array_search($ord['status'], $steps, true);
        if ($stepIdx === false) $stepIdx = -1;
        $showOtp = ($ord['status'] === 'Out for Delivery' && !empty($ord['delivery_otp']));
      ?>
        <article class="glass-card order-card" id="order-<?= e($ord['order_number']) ?>">
          <div class="order-head">
            <div>
              <div class="order-id"><?= e($ord['order_number']) ?></div>
              <small class="muted">Placed on <?= date('d M Y, h:i A', strtotime($ord['created_at'])) ?> · <?= e($ord['payment_method']) ?> (<?= e($ord['payment_status']) ?>)</small>
            </div>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
              <span class="badge <?= e(status_badge_class($ord['status'])) ?>"><?= e($ord['status']) ?></span>
              <strong class="mono" style="font-size:17px"><?= inr($ord['total_amount']) ?></strong>
              <a href="<?= e(app_url('invoice.php?order=' . urlencode($ord['order_number']))) ?>" target="_blank" class="btn btn-secondary btn-sm">
                <?= icon_svg('printer', 14) ?> Invoice
              </a>
            </div>
          </div>

          <!-- ZERO-COST IN-APP 4-DIGIT DELIVERY OTP DISPLAY -->
          <?php if ($showOtp): ?>
            <div class="otp-banner">
              <div>
                <div class="mono text-cyan" style="font-size:12px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase">
                  <?= icon_svg('key', 14) ?> Delivery OTP Verification PIN
                </div>
                <p style="margin:4px 0 0;font-size:13.5px;color:var(--text-1)">
                  Share this exact 4-digit PIN with <strong><?= e($ord['partner_name'] ?: 'your delivery partner') ?></strong>
                  <?php if (!empty($ord['partner_phone'])): ?>
                    (<a href="tel:<?= e($ord['partner_phone']) ?>" class="text-cyan"><?= e($ord['partner_phone']) ?></a>)
                  <?php endif; ?>
                  only after inspecting your components.
                </p>
              </div>
              <div style="display:flex;align-items:center;gap:12px">
                <div class="otp-digits" aria-label="Delivery OTP <?= e($ord['delivery_otp']) ?>">
                  <?php foreach (str_split((string)$ord['delivery_otp']) as $digit): ?>
                    <span class="otp-digit"><?= e($digit) ?></span>
                  <?php endforeach; ?>
                </div>
                <button type="button" class="btn btn-outline-cyan btn-sm" data-copy="<?= e($ord['delivery_otp']) ?>">
                  <?= icon_svg('copy', 14) ?> Copy
                </button>
              </div>
            </div>
          <?php elseif ($ord['status'] === 'Delivered'): ?>
            <div class="alert alert-success" style="margin:12px 0;padding:10px 14px;font-size:13px">
              ✓ Delivered &amp; verified via 4-digit OTP<?= $ord['otp_verified_at'] ? ' on ' . date('d M Y, h:i A', strtotime($ord['otp_verified_at'])) : '' ?>.
            </div>
          <?php endif; ?>

          <!-- Real-Time Order Status Timeline -->
          <?php if ($ord['status'] !== 'Cancelled'): ?>
            <div class="timeline" aria-label="Order progress timeline">
              <?php foreach ($steps as $i => $label):
                $cls = ($i < $stepIdx || $ord['status'] === 'Delivered') ? 'done' : ($i === $stepIdx ? 'current' : '');
                $ts = $ord['history_map'][$label] ?? null;
              ?>
                <div class="tl-step <?= $cls ?>">
                  <span class="tl-dot"><?= ($cls === 'done') ? '✓' : '' ?></span>
                  <span class="tl-label"><?= e($label) ?></span>
                  <span class="tl-time"><?= $ts ? date('d M, H:i', strtotime($ts)) : '—' ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <!-- Ordered Items -->
          <div style="border-top:1px solid var(--border);padding-top:14px">
            <?php foreach ($ord['items'] as $it): ?>
              <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:8px 0;flex-wrap:wrap">
                <div style="display:flex;align-items:center;gap:12px;min-width:0;flex:1">
                  <img src="<?= e(asset_url($it['product_image'])) ?>" alt="" style="width:54px;height:40px;object-fit:cover;border-radius:8px;background:var(--bg-1)">
                  <div style="min-width:0">
                    <strong style="display:block;font-size:14px"><?= e($it['product_name']) ?></strong>
                    <small class="mono muted"><?= e($it['product_sku']) ?> · Qty: <?= (int)$it['quantity'] ?> × <?= inr($it['unit_price']) ?></small>
                  </div>
                </div>
                <div style="display:flex;align-items:center;gap:12px">
                  <span class="mono" style="font-weight:700"><?= inr($it['line_total']) ?></span>
                  <?php if ($ord['status'] === 'Delivered'): ?>
                    <button type="button" class="btn btn-outline-cyan btn-sm"
                      data-open-return
                      data-order-id="<?= (int)$ord['id'] ?>"
                      data-order-num="<?= e($ord['order_number']) ?>"
                      data-item-id="<?= (int)$it['id'] ?>"
                      data-item-name="<?= e($it['product_name']) ?>">
                      <?= icon_svg('rotate', 13) ?> Return / Replace
                    </button>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--border);font-size:12.5px;color:var(--text-2);display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px">
            <span>Ship to: <strong><?= e($ord['shipping_name']) ?></strong> · <?= e($ord['shipping_address']) ?>, <?= e($ord['shipping_city']) ?> - <?= e($ord['shipping_pincode']) ?></span>
            <?php if (!empty($ord['coupon_code'])): ?>
              <span class="text-success mono">Coupon <?= e($ord['coupon_code']) ?> (−<?= inr($ord['discount_amount']) ?>)</span>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    <?php endif; ?>

    <!-- Return / Replacement Portal Section -->
    <div id="returns" style="margin-top:44px">
      <div class="section-head">
        <div>
          <h2>Return &amp; Replacement Portal</h2>
          <p>Track damaged/DOA component replacement requests and admin approvals.</p>
        </div>
      </div>

      <?php if ($returns): ?>
        <div class="table-wrap">
          <table class="data-table">
            <thead>
              <tr>
                <th>Request #</th>
                <th>Order</th>
                <th>Component</th>
                <th>Type / Reason</th>
                <th>Status</th>
                <th>Admin Note</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($returns as $ret): ?>
                <tr>
                  <td class="mono text-cyan"><strong><?= e($ret['return_number']) ?></strong></td>
                  <td class="mono"><?= e($ret['order_number']) ?></td>
                  <td><?= e($ret['product_name'] ?: 'Full Order') ?></td>
                  <td>
                    <strong><?= e($ret['request_type']) ?></strong><br>
                    <small class="muted"><?= e($ret['reason']) ?></small>
                  </td>
                  <td><span class="badge <?= e(status_badge_class($ret['status'])) ?>"><?= e($ret['status']) ?></span></td>
                  <td class="muted" style="max-width:220px"><?= e($ret['admin_note'] ?: 'Awaiting admin review') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <div class="glass-card empty-state" style="padding:32px">
          <p class="muted" style="margin:0">No return or replacement requests submitted yet. Delivered orders show a <strong>Return / Replace</strong> button next to each component.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- Return / Replacement Request Modal -->
<div class="modal-backdrop" id="returnModal" hidden>
  <div class="modal-panel">
    <div class="modal-head">
      <h3>Submit Return / Replacement Request</h3>
      <button type="button" class="icon-btn" id="closeReturnModal">&times;</button>
    </div>
    <form id="returnForm">
      <input type="hidden" name="order_id" id="retOrderId">
      <input type="hidden" name="order_item_id" id="retItemId">
      <div class="alert alert-info" style="margin-bottom:16px">
        Order <strong class="mono" id="retOrderNum"></strong> · <span id="retItemName"></span>
      </div>
      <div class="form-row">
        <div class="field">
          <label>Request Type</label>
          <select name="request_type" class="select">
            <option value="Replacement">Replacement (Recommended)</option>
            <option value="Return">Return &amp; Refund</option>
          </select>
        </div>
        <div class="field">
          <label>Reason</label>
          <select name="reason" class="select">
            <option value="Damaged in transit">Damaged in transit</option>
            <option value="DOA / Defective component">DOA / Defective component</option>
            <option value="Wrong item received">Wrong item received</option>
            <option value="Missing pins / accessories">Missing pins / accessories</option>
            <option value="Pinout mismatch / Not as described">Pinout mismatch / Not as described</option>
          </select>
        </div>
      </div>
      <div class="field">
        <label>Describe the issue *</label>
        <textarea name="details" class="textarea" required placeholder="Mention damaged pins, power failure symptom, or missing accessories…"></textarea>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:10px">
        <button type="button" class="btn btn-secondary" id="cancelReturnBtn">Cancel</button>
        <button type="submit" class="btn btn-primary">Submit Request</button>
      </div>
    </form>
  </div>
</div>

<script>
  const retModal = document.getElementById('returnModal');
  document.querySelectorAll('[data-open-return]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.getElementById('retOrderId').value = btn.dataset.orderId;
      document.getElementById('retItemId').value = btn.dataset.itemId;
      document.getElementById('retOrderNum').textContent = btn.dataset.orderNum;
      document.getElementById('retItemName').textContent = btn.dataset.itemName;
      retModal.hidden = false;
    });
  });
  const closeRet = () => { retModal.hidden = true; };
  document.getElementById('closeReturnModal')?.addEventListener('click', closeRet);
  document.getElementById('cancelReturnBtn')?.addEventListener('click', closeRet);
  retModal?.addEventListener('click', (e) => { if (e.target === retModal) closeRet(); });

  document.getElementById('returnForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    const data = await window.vkFetch('api/returns.php', {
      method: 'POST',
      body: {
        order_id: Number(fd.get('order_id')),
        order_item_id: Number(fd.get('order_item_id')),
        request_type: String(fd.get('request_type')),
        reason: String(fd.get('reason')),
        details: String(fd.get('details') || ''),
      },
    });
    if (data.ok) {
      window.vkToast(data.message, 'success');
      closeRet();
      setTimeout(() => location.reload(), 650);
    } else {
      window.vkToast(data.error || 'Could not submit request.', 'error');
    }
  });
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
