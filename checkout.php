<?php
/**
 * VoltKart - Checkout & Mock Payment (UPI / Card / Cash on Delivery)
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$user = require_login();
$pdo = get_db();
$uid = (int)$user['id'];
$freshUser = refresh_session_user() ?? $user;

// Fetch cart items
$cStmt = $pdo->prepare('SELECT ci.product_id, ci.quantity, p.name, p.sku, p.price, p.stock,
    (SELECT pi.image_url FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC LIMIT 1) AS image
    FROM cart_items ci
    JOIN products p ON p.id = ci.product_id
    WHERE ci.user_id = ? AND p.is_active = 1');
$cStmt->execute([$uid]);
$items = $cStmt->fetchAll();

if (!$items) {
    header('Location: ' . app_url('cart.php'));
    exit;
}

$subtotal = 0.0;
foreach ($items as $it) {
    $subtotal += (float)$it['price'] * (int)$it['quantity'];
}

$couponInput = strtoupper(trim((string)($_POST['coupon_code'] ?? ($_GET['coupon'] ?? ''))));
$totals = calculate_totals($subtotal, $couponInput);
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please reload and try again.';
    } else {
        $shipName = trim((string)($_POST['shipping_name'] ?? ''));
        $shipPhone = preg_replace('/\D+/', '', (string)($_POST['shipping_phone'] ?? '')) ?? '';
        $shipAddr = trim((string)($_POST['shipping_address'] ?? ''));
        $shipCity = trim((string)($_POST['shipping_city'] ?? ''));
        $shipState = trim((string)($_POST['shipping_state'] ?? ''));
        $shipPin = preg_replace('/\D+/', '', (string)($_POST['shipping_pincode'] ?? '')) ?? '';
        $method = (string)($_POST['payment_method'] ?? 'UPI');
        $notes = trim((string)($_POST['notes'] ?? ''));

        if (!in_array($method, ['UPI', 'Card', 'COD'], true)) {
            $method = 'UPI';
        }

        if ($shipName === '' || strlen($shipPhone) < 10 || $shipAddr === '' || $shipCity === '' || strlen($shipPin) < 5) {
            $error = 'Please fill in all required shipping address fields (10-digit phone & valid pincode).';
        } else {
            try {
                $pdo->beginTransaction();

                // Re-verify live stock with row locking
                $checkStmt = $pdo->prepare('SELECT id, name, sku, price, stock FROM products WHERE id = ? FOR UPDATE');
                $decStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
                $verifiedItems = [];
                $liveSubtotal = 0.0;

                foreach ($items as $it) {
                    $checkStmt->execute([(int)$it['product_id']]);
                    $prod = $checkStmt->fetch();
                    $qty = (int)$it['quantity'];
                    if (!$prod || (int)$prod['stock'] < $qty) {
                        throw new RuntimeException('Insufficient stock for ' . ($prod['name'] ?? 'an item') . '. Please update your cart.');
                    }
                    $decStmt->execute([$qty, (int)$prod['id'], $qty]);
                    $line = (float)$prod['price'] * $qty;
                    $liveSubtotal += $line;
                    $verifiedItems[] = [
                        'product_id' => (int)$prod['id'],
                        'name' => $prod['name'],
                        'sku' => $prod['sku'],
                        'image' => $it['image'] ?: 'assets/images/products/arduino-uno.jpg',
                        'price' => (float)$prod['price'],
                        'quantity' => $qty,
                        'line_total' => $line,
                    ];
                }

                $finalTotals = calculate_totals($liveSubtotal, $couponInput);
                $orderNum = generate_order_number('VK');
                $paymentStatus = ($method === 'COD') ? 'Pending' : 'Paid';
                $paymentRef = match ($method) {
                    'UPI'  => 'UPI-MOCK-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)),
                    'Card' => 'CARD-MOCK-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)),
                    default => 'COD-PENDING',
                };

                $ordIns = $pdo->prepare('INSERT INTO orders (
                    order_number, user_id, status, payment_method, payment_status, payment_ref, coupon_code,
                    subtotal, discount_amount, shipping_fee, gst_amount, total_amount,
                    shipping_name, shipping_phone, shipping_address, shipping_city, shipping_state, shipping_pincode, notes
                ) VALUES (?, ?, "Order Placed", ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');

                $ordIns->execute([
                    $orderNum, $uid, $method, $paymentStatus, $paymentRef, $finalTotals['coupon_code'],
                    $finalTotals['subtotal'], $finalTotals['discount_amount'], $finalTotals['shipping_fee'],
                    $finalTotals['gst_amount'], $finalTotals['total_amount'],
                    mb_substr($shipName, 0, 120), mb_substr($shipPhone, 0, 20), mb_substr($shipAddr, 0, 500),
                    mb_substr($shipCity, 0, 80), mb_substr($shipState ?: 'Tamil Nadu', 0, 80), mb_substr($shipPin, 0, 12),
                    mb_substr($notes, 0, 255),
                ]);

                $orderId = (int)$pdo->lastInsertId();

                $itemIns = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, product_sku, product_image, unit_price, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                foreach ($verifiedItems as $vi) {
                    $itemIns->execute([$orderId, $vi['product_id'], $vi['name'], $vi['sku'], $vi['image'], $vi['price'], $vi['quantity'], $vi['line_total']]);
                }

                $histIns = $pdo->prepare('INSERT INTO order_status_history (order_id, status, note, updated_by) VALUES (?, "Order Placed", ?, ?)');
                $histIns->execute([$orderId, 'Order placed via ' . $method . ' (' . $paymentStatus . ')', $uid]);

                // Save default address for faster repeat checkout
                $pdo->prepare('UPDATE users SET phone = ?, default_address = ?, city = ?, state = ?, pincode = ? WHERE id = ?')
                    ->execute([mb_substr($shipPhone, 0, 20), mb_substr($shipAddr, 0, 500), mb_substr($shipCity, 0, 80), mb_substr($shipState ?: 'Tamil Nadu', 0, 80), mb_substr($shipPin, 0, 12), $uid]);

                // Clear cart
                $pdo->prepare('DELETE FROM cart_items WHERE user_id = ?')->execute([$uid]);
                $pdo->commit();

                header('Location: ' . app_url('orders.php?placed=' . urlencode($orderNum)));
                exit;
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = $ex->getMessage();
            }
        }
    }
}

$pageTitle = 'Checkout';
require __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <nav class="breadcrumb">
      <a href="<?= e(app_url('cart.php')) ?>">Cart</a><span>/</span><span>Checkout</span>
    </nav>
    <h1 style="margin:0 0 20px;font-size:28px;letter-spacing:-0.02em">Checkout &amp; Payment</h1>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" class="cart-layout" id="checkoutForm">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="coupon_code" value="<?= e($totals['coupon_code'] ?? '') ?>">

      <div class="glass-card" style="padding:26px">
        <h2 style="margin:0 0 16px;font-size:19px">1. Shipping Address</h2>
        <div class="form-row">
          <div class="field">
            <label for="shipName">Full Name *</label>
            <input id="shipName" name="shipping_name" class="input" required value="<?= e($_POST['shipping_name'] ?? $freshUser['name']) ?>">
          </div>
          <div class="field">
            <label for="shipPhone">Mobile Number *</label>
            <input id="shipPhone" name="shipping_phone" class="input" required placeholder="10-digit number" value="<?= e($_POST['shipping_phone'] ?? ($freshUser['phone'] ?? '')) ?>">
          </div>
        </div>
        <div class="field">
          <label for="shipAddr">Hostel / Dept Lab / Street Address *</label>
          <textarea id="shipAddr" name="shipping_address" class="textarea" required placeholder="e.g. Hostel Block C, Room 214, ECE Wing"><?= e($_POST['shipping_address'] ?? ($freshUser['default_address'] ?? '')) ?></textarea>
        </div>
        <div class="form-row-3">
          <div class="field">
            <label for="shipCity">City *</label>
            <input id="shipCity" name="shipping_city" class="input" required value="<?= e($_POST['shipping_city'] ?? ($freshUser['city'] ?? 'Chennai')) ?>">
          </div>
          <div class="field">
            <label for="shipState">State *</label>
            <input id="shipState" name="shipping_state" class="input" required value="<?= e($_POST['shipping_state'] ?? ($freshUser['state'] ?? 'Tamil Nadu')) ?>">
          </div>
          <div class="field">
            <label for="shipPin">Pincode *</label>
            <input id="shipPin" name="shipping_pincode" class="input" required maxlength="6" placeholder="600025" value="<?= e($_POST['shipping_pincode'] ?? ($freshUser['pincode'] ?? '')) ?>">
          </div>
        </div>
        <div class="field">
          <label for="orderNotes">Delivery Instructions (Optional)</label>
          <input id="orderNotes" name="notes" class="input" placeholder="e.g. Call 5 mins before lab delivery" value="<?= e($_POST['notes'] ?? '') ?>">
        </div>

        <h2 style="margin:26px 0 14px;font-size:19px">2. Payment Mode <span class="badge badge-cyan" style="margin-left:8px">Test / Demo Mode</span></h2>
        <label class="payment-option">
          <input type="radio" name="payment_method" value="UPI" checked>
          <div>
            <strong>UPI (GPay / PhonePe / Paytm)</strong>
            <small>Instant simulated UPI confirmation — zero real charge.</small>
          </div>
        </label>
        <div id="upiBox" class="field" style="padding:0 10px">
          <input type="text" class="input mono" placeholder="student@okaxis (mock UPI ID)" value="student@okhdfcbank">
        </div>

        <label class="payment-option">
          <input type="radio" name="payment_method" value="Card">
          <div>
            <strong>Credit / Debit Card</strong>
            <small>Simulated card gateway for college project demonstration.</small>
          </div>
        </label>
        <div id="cardBox" class="form-row" hidden style="padding:0 10px">
          <input type="text" class="input mono" placeholder="4242 •••• •••• 4242" value="4242 4242 4242 4242">
          <input type="text" class="input mono" placeholder="12/28  ·  CVV 123" value="12/28 · 123">
        </div>

        <label class="payment-option">
          <input type="radio" name="payment_method" value="COD">
          <div>
            <strong>Cash on Delivery (COD)</strong>
            <small>Pay directly to the delivery partner after verifying your 4-digit OTP.</small>
          </div>
        </label>
      </div>

      <aside class="glass-card summary-card">
        <h3 style="margin:0 0 14px;font-size:18px">Order Review (<?= count($items) ?> item<?= count($items) === 1 ? '' : 's' ?>)</h3>
        <div style="max-height:240px;overflow-y:auto;margin-bottom:14px">
          <?php foreach ($items as $it): ?>
            <div style="display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid var(--border);font-size:13px">
              <span><?= e(mb_strimwidth($it['name'], 0, 34, '…')) ?> × <strong><?= (int)$it['quantity'] ?></strong></span>
              <span class="mono"><?= inr((float)$it['price'] * (int)$it['quantity']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="summary-row"><span>Subtotal</span><span class="mono"><?= inr($totals['subtotal']) ?></span></div>
        <?php if ($totals['discount_amount'] > 0): ?>
          <div class="summary-row text-success"><span>Coupon (<?= e($totals['coupon_code']) ?>)</span><span class="mono">−<?= inr($totals['discount_amount']) ?></span></div>
        <?php endif; ?>
        <div class="summary-row"><span>Shipping</span><span class="mono"><?= $totals['shipping_fee'] == 0 ? '<span class="text-success">FREE</span>' : inr($totals['shipping_fee']) ?></span></div>
        <div class="summary-row"><span>GST (18%)</span><span class="mono"><?= inr($totals['gst_amount']) ?></span></div>
        <div class="summary-row total"><span>Payable Total</span><span class="mono text-cyan"><?= inr($totals['total_amount']) ?></span></div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:16px">
          Place Order · <?= inr($totals['total_amount']) ?>
        </button>
        <p class="muted" style="font-size:11.5px;text-align:center;margin:10px 0 0">
          Your 4-digit delivery OTP will appear inside <strong>My Orders</strong> once dispatched.
        </p>
      </aside>
    </form>
  </div>
</section>

<script>
  document.querySelectorAll('input[name="payment_method"]').forEach((r) => {
    r.addEventListener('change', () => {
      document.getElementById('upiBox').hidden = r.value !== 'UPI';
      document.getElementById('cardBox').hidden = r.value !== 'Card';
    });
  });
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
