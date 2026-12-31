</main>

<footer class="site-footer">
  <div class="container footer-grid">
    <div class="footer-brand">
      <a href="<?= e(app_url('index.php')) ?>" class="brand">
        <span class="brand-mark"><?= icon_svg('zap', 18) ?></span>
        <span class="brand-text">
          <strong>Volt<span>Kart</span></strong>
          <small>ECE &amp; EEE LAB STORE</small>
        </span>
      </a>
      <p>Built for engineering students who ship hardware. Authentic boards, tested sensors, transparent specs, and zero-cost in-app OTP delivery verification.</p>
      <div class="footer-badges">
        <span>7-Day Lab Replacement</span>
        <span>Coupon: ECE10</span>
      </div>
    </div>

    <div>
      <h4>Shop Categories</h4>
      <ul>
        <li><a href="<?= e(app_url('products.php?category=microcontrollers')) ?>">Microcontrollers</a></li>
        <li><a href="<?= e(app_url('products.php?category=sensors')) ?>">Sensors &amp; Modules</a></li>
        <li><a href="<?= e(app_url('products.php?category=motors-drivers')) ?>">Motors &amp; Drivers</a></li>
        <li><a href="<?= e(app_url('products.php?category=multimeters')) ?>">Multimeters &amp; Soldering</a></li>
      </ul>
    </div>

    <div>
      <h4>Student Portals</h4>
      <ul>
        <li><a href="<?= e(app_url('orders.php')) ?>">Track Orders &amp; OTP</a></li>
        <li><a href="<?= e(app_url('orders.php#returns')) ?>">Return / Replacement</a></li>
        <li><a href="<?= e(app_url('cart.php')) ?>">Shopping Cart</a></li>
        <li><a href="<?= e(app_url('login.php')) ?>">Google Sign-In</a></li>
      </ul>
    </div>

    <div>
      <h4>Operations</h4>
      <ul>
        <li><a href="<?= e(app_url('delivery/index.php')) ?>">Delivery Partner Portal</a></li>
        <li><a href="<?= e(app_url('admin/index.php')) ?>">Admin Dashboard</a></li>
        <li><span class="muted">Free shipping above ₹499</span></li>
        <li><span class="muted">Powered by PHP 8 + MySQL</span></li>
      </ul>
    </div>
  </div>
  <div class="container footer-bottom">
    <span>&copy; <?= date('Y') ?> VoltKart Engineering Hardware Store.</span>
    <span>Student demo ready · ProFreeHost compatible</span>
  </div>
</footer>

<div class="toast-stack" id="toastStack" aria-live="polite"></div>

<script>
  window.VOLTKART = {
    baseUrl: <?= json_encode(BASE_URL) ?>,
    csrfToken: <?= json_encode(csrf_token()) ?>,
    isLoggedIn: <?= is_logged_in() ? 'true' : 'false' ?>,
    demoMode: <?= DEMO_MODE ? 'true' : 'false' ?>,
    firebase: {
      apiKey: <?= json_encode(FIREBASE_API_KEY) ?>,
      authDomain: <?= json_encode(FIREBASE_AUTH_DOMAIN) ?>,
      projectId: <?= json_encode(FIREBASE_PROJECT_ID) ?>,
      appId: <?= json_encode(FIREBASE_APP_ID) ?>
    }
  };
</script>
<script src="<?= e(app_url('assets/js/app.js')) ?>" defer></script>
<?php if (!empty($extraScripts) && is_array($extraScripts)): ?>
  <?php foreach ($extraScripts as $scriptPath): ?>
    <script src="<?= e(app_url($scriptPath)) ?>" defer></script>
  <?php endforeach; ?>
<?php endif; ?>
</body>
</html>
