<?php
/**
 * Reusable Flipkart-style product card partial
 * Expects $p array with id, slug, name, category_name, price, mrp, stock, badge, rating_avg, rating_count, image
 */
$off = discount_pct($p['price'], $p['mrp']);
$stockNum = (int)$p['stock'];
$stockClass = $stockNum <= 0 ? 'stock-out' : ($stockNum <= 10 ? 'stock-low' : 'stock-in');
$stockLabel = $stockNum <= 0 ? 'Out of stock' : ($stockNum <= 10 ? "Only $stockNum left" : 'In stock');
$imgUrl = asset_url($p['image'] ?: 'assets/images/products/arduino-uno.jpg');
?>
<article class="product-card">
  <a href="<?= e(app_url('product.php?slug=' . urlencode($p['slug']))) ?>" class="product-thumb">
    <img src="<?= e($imgUrl) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
    <?php if (!empty($p['badge'])): ?>
      <span class="product-flag"><?= e($p['badge']) ?></span>
    <?php endif; ?>
    <?php if ($off >= 5): ?>
      <span class="product-off"><?= $off ?>% OFF</span>
    <?php endif; ?>
  </a>
  <div class="product-body">
    <span class="product-cat"><?= e($p['category_name']) ?></span>
    <a href="<?= e(app_url('product.php?slug=' . urlencode($p['slug']))) ?>" class="product-title"><?= e($p['name']) ?></a>
    <div class="product-rating">
      <span class="rating-pill"><?= number_format((float)$p['rating_avg'], 1) ?> ★</span>
      <span>(<?= (int)$p['rating_count'] ?>)</span>
    </div>
    <div class="product-price-row">
      <span class="price-now"><?= inr($p['price']) ?></span>
      <?php if ($off > 0): ?>
        <span class="price-mrp"><?= inr($p['mrp']) ?></span>
      <?php endif; ?>
    </div>
    <div class="product-footer">
      <span class="stock-dot <?= $stockClass ?>"><?= $stockLabel ?></span>
      <button
        type="button"
        class="btn btn-outline-cyan btn-sm"
        data-add-cart="<?= (int)$p['id'] ?>"
        <?= $stockNum <= 0 ? 'disabled' : '' ?>
      >
        <?= $stockNum <= 0 ? 'Sold Out' : 'Add' ?>
      </button>
    </div>
  </div>
</article>
