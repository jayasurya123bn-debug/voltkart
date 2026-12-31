<?php
/**
 * VoltKart - Shopping Cart Page
 * Works seamlessly for signed-in users (MySQL) and guests (localStorage preview).
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Shopping Cart';
$extraScripts = ['assets/js/cart.js'];
require __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <h1>Shopping Cart</h1>
        <p>Review your ECE/EEE components before heading to checkout.</p>
      </div>
      <a href="<?= e(app_url('products.php')) ?>" class="btn btn-secondary btn-sm">Continue Shopping</a>
    </div>

    <div id="cartContainer">
      <div class="glass-card empty-state"><p class="muted">Loading your cart…</p></div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
