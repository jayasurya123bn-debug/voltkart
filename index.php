<?php
/**
 * VoltKart - Home / Storefront Page
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$pdo = get_db();
$categories = get_categories();

$featured = $pdo->query(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
            (SELECT pi.image_url FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1) AS image
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1 AND p.is_featured = 1
     ORDER BY p.rating_avg DESC, p.id ASC
     LIMIT 8'
)->fetchAll();

$allProducts = $pdo->query(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug,
            (SELECT pi.image_url FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1) AS image
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.is_active = 1
     ORDER BY p.id ASC
     LIMIT 12'
)->fetchAll();

$pageTitle = 'ECE & EEE Components & Project Kits';
require __DIR__ . '/includes/header.php';
?>

<!-- Hero Banner -->
<section class="hero">
  <div class="container">
    <div class="hero-frame">
      <img src="<?= e(app_url('assets/images/products/hero-workbench.jpg')) ?>" alt="VoltKart ECE and EEE electronics workbench" class="hero-bg">
      <div class="hero-overlay"></div>
      <div class="hero-content">
        <div class="hero-eyebrow">Built for ECE &amp; EEE Engineering Students</div>
        <h1>Build smarter circuits. Ship your lab kit fast.</h1>
        <p>Authentic Arduino, ESP32, STM32, sensors, multimeters, and soldering gear — complete with 5-angle pinout views and zero-cost in-app delivery OTP verification.</p>
        <div class="hero-cta">
          <a href="<?= e(app_url('products.php')) ?>" class="btn btn-primary btn-lg">
            Shop Components <?= icon_svg('arrow-right', 18) ?>
          </a>
          <a href="<?= e(app_url('products.php?category=microcontrollers')) ?>" class="btn btn-secondary btn-lg">
            Explore Microcontrollers
          </a>
        </div>
        <div class="hero-stats">
          <div>
            <strong>16+</strong>
            <span>Lab-tested SKUs</span>
          </div>
          <div>
            <strong>5-Angle</strong>
            <span>Pinout &amp; PCB Views</span>
          </div>
          <div>
            <strong>ECE10</strong>
            <span>10% Student Discount</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Trust Strip -->
    <div class="trust-strip">
      <div class="trust-item">
        <?= icon_svg('shield', 22) ?>
        <div><strong>ESD-Safe Packing</strong><small>Anti-static pouches on ICs</small></div>
      </div>
      <div class="trust-item">
        <?= icon_svg('key', 22) ?>
        <div><strong>In-App Delivery OTP</strong><small>4-digit PIN right in My Orders</small></div>
      </div>
      <div class="trust-item">
        <?= icon_svg('rotate', 22) ?>
        <div><strong>7-Day Lab Replacement</strong><small>DOA / damaged part portal</small></div>
      </div>
      <div class="trust-item">
        <?= icon_svg('truck', 22) ?>
        <div><strong>Free Shipping ₹499+</strong><small>Fast campus &amp; hostel drops</small></div>
      </div>
    </div>
  </div>
</section>

<!-- 8 ECE / EEE Categories -->
<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <h2>Shop by Category</h2>
        <p>Curated hardware essentials for labs, hackathons, and final-year projects.</p>
      </div>
      <a href="<?= e(app_url('products.php')) ?>" class="btn btn-secondary btn-sm">View All</a>
    </div>
    <div class="category-grid">
      <?php foreach ($categories as $cat): ?>
        <a href="<?= e(app_url('products.php?category=' . urlencode($cat['slug']))) ?>" class="cat-card">
          <span class="cat-icon"><?= icon_svg($cat['icon_name'] ?: 'cpu', 20) ?></span>
          <div>
            <strong><?= e($cat['name']) ?></strong>
            <small><?= (int)$cat['product_count'] ?> item<?= (int)$cat['product_count'] === 1 ? '' : 's' ?></small>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Featured Picks -->
<section class="section" style="padding-top:10px">
  <div class="container">
    <div class="section-head">
      <div>
        <h2>Featured Project Gear</h2>
        <p>Top-rated boards, sensors, and instruments picked by seniors.</p>
      </div>
      <a href="<?= e(app_url('products.php?sort=rating')) ?>" class="btn btn-outline-cyan btn-sm">Top Rated</a>
    </div>
    <div class="product-grid">
      <?php foreach ($featured as $p): ?>
        <?php require __DIR__ . '/includes/product_card.php'; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Full Catalog Teaser with Category Quick Pills -->
<section class="section" style="padding-top:10px">
  <div class="container">
    <div class="section-head">
      <div>
        <h2>Lab Essentials Catalog</h2>
        <p>Filter quickly by category or search live from the header bar.</p>
      </div>
    </div>
    <div class="glass-card filter-bar">
      <div class="pill-strip">
        <a href="<?= e(app_url('products.php')) ?>" class="pill active">All Items</a>
        <?php foreach ($categories as $cat): ?>
          <a href="<?= e(app_url('products.php?category=' . urlencode($cat['slug']))) ?>" class="pill"><?= e($cat['name']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="product-grid">
      <?php foreach ($allProducts as $p): ?>
        <?php require __DIR__ . '/includes/product_card.php'; ?>
      <?php endforeach; ?>
    </div>
    <div style="text-align:center;margin-top:28px">
      <a href="<?= e(app_url('products.php')) ?>" class="btn btn-secondary btn-lg">
        Browse Complete Catalog <?= icon_svg('arrow-right', 18) ?>
      </a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
