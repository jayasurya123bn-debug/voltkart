<?php
/**
 * VoltKart - Flipkart-Style Product Details Page
 * Includes 5-Angle Swipeable/Clickable Image Slider (Top, Bottom, Side, Pinout, In-Context),
 * Technical Specifications Table, Pinout Summary, and Student Reviews.
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$pdo = get_db();
$slug = trim((string)($_GET['slug'] ?? ''));
$id = (int)($_GET['id'] ?? 0);

if ($slug !== '') {
    $stmt = $pdo->prepare('SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p JOIN categories c ON c.id = p.category_id WHERE p.slug = ? AND p.is_active = 1 LIMIT 1');
    $stmt->execute([$slug]);
} else {
    $stmt = $pdo->prepare('SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM products p JOIN categories c ON c.id = p.category_id WHERE p.id = ? AND p.is_active = 1 LIMIT 1');
    $stmt->execute([$id]);
}

$product = $stmt->fetch();
if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product Not Found';
    require __DIR__ . '/includes/header.php';
    echo '<section class="container section"><div class="glass-card empty-state"><div class="empty-icon">⚡</div><h2>Component Not Found</h2><p>This part may have been removed or moved to a new SKU.</p><a class="btn btn-primary" href="' . e(app_url('products.php')) . '">Browse Catalog</a></div></section>';
    require __DIR__ . '/includes/footer.php';
    exit;
}

$pid = (int)$product['id'];

$imgStmt = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC');
$imgStmt->execute([$pid]);
$images = $imgStmt->fetchAll();

if (!$images) {
    $images = [
        ['angle_type' => 'top', 'label' => 'Top View', 'image_url' => 'assets/images/products/arduino-uno.jpg'],
        ['angle_type' => 'bottom', 'label' => 'Bottom View', 'image_url' => 'api/angle_svg.php?slug=' . $product['slug'] . '&angle=bottom'],
        ['angle_type' => 'side', 'label' => 'Side Profile', 'image_url' => 'api/angle_svg.php?slug=' . $product['slug'] . '&angle=side'],
        ['angle_type' => 'pinout', 'label' => 'Pinout Diagram', 'image_url' => 'api/angle_svg.php?slug=' . $product['slug'] . '&angle=pinout'],
        ['angle_type' => 'context', 'label' => 'In-Context Usage', 'image_url' => 'api/angle_svg.php?slug=' . $product['slug'] . '&angle=context'],
    ];
}

$specs = json_decode((string)($product['specs_json'] ?? '{}'), true);
if (!is_array($specs)) $specs = [];

$pinouts = json_decode((string)($product['pinout_json'] ?? '[]'), true);
if (!is_array($pinouts)) $pinouts = [];

$revStmt = $pdo->prepare('SELECT r.*, u.name AS user_name, u.avatar_url FROM reviews r JOIN users u ON u.id = r.user_id WHERE r.product_id = ? ORDER BY r.created_at DESC');
$revStmt->execute([$pid]);
$reviews = $revStmt->fetchAll();

$relStmt = $pdo->prepare(
    'SELECT p.*, c.name AS category_name,
            (SELECT pi.image_url FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC LIMIT 1) AS image
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1
     ORDER BY p.rating_avg DESC LIMIT 4'
);
$relStmt->execute([(int)$product['category_id'], $pid]);
$related = $relStmt->fetchAll();

$off = discount_pct($product['price'], $product['mrp']);
$stockNum = (int)$product['stock'];
$pageTitle = $product['name'];
$pageDesc = $product['short_desc'];
$extraScripts = ['assets/js/slider.js'];
require __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <nav class="breadcrumb">
      <a href="<?= e(app_url('index.php')) ?>">Home</a><span>/</span>
      <a href="<?= e(app_url('products.php?category=' . urlencode($product['category_slug']))) ?>"><?= e($product['category_name']) ?></a><span>/</span>
      <span><?= e(mb_strimwidth($product['name'], 0, 46, '…')) ?></span>
    </nav>

    <div class="pdp-grid">
      <!-- Left: Multi-Angle Swipeable Image Slider -->
      <div class="glass-card gallery-card">
        <div class="slider-viewport" id="productSlider" tabindex="0" aria-label="Product multi-angle image gallery">
          <div class="slider-track" id="sliderTrack">
            <?php foreach ($images as $idx => $img): ?>
              <div class="slider-slide" data-zoom-src="<?= e(asset_url($img['image_url'])) ?>" data-zoom-label="<?= e($img['label']) ?>">
                <img src="<?= e(asset_url($img['image_url'])) ?>" alt="<?= e($product['name'] . ' — ' . $img['label']) ?>" loading="<?= $idx === 0 ? 'eager' : 'lazy' ?>">
                <span class="slide-angle-pill"><?= e($img['label']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
          <button type="button" class="slider-arrow slider-prev" id="sliderPrev" aria-label="Previous angle"><?= icon_svg('chevron-left', 20) ?></button>
          <button type="button" class="slider-arrow slider-next" id="sliderNext" aria-label="Next angle"><?= icon_svg('chevron-right', 20) ?></button>
          <span class="slider-counter" id="sliderCounter">1 / <?= count($images) ?></span>
        </div>

        <div class="thumb-strip" id="thumbStrip">
          <?php foreach ($images as $idx => $img): ?>
            <button type="button" class="thumb-btn <?= $idx === 0 ? 'active' : '' ?>" data-slide="<?= $idx ?>">
              <img src="<?= e(asset_url($img['image_url'])) ?>" alt="<?= e($img['label']) ?>">
              <span><?= e(explode(' ', $img['label'])[0]) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
        <p class="muted" style="font-size:12px;text-align:center;margin:10px 0 0">
          Swipe, click thumbnails, or use ← → arrow keys · Click image to zoom
        </p>
      </div>

      <!-- Right: Product Info & Flipkart-style Buy Actions -->
      <div class="glass-card pdp-info">
        <div class="pdp-sku"><?= e($product['brand']) ?> · SKU: <?= e($product['sku']) ?></div>
        <h1><?= e($product['name']) ?></h1>

        <div class="product-rating" style="margin-bottom:14px">
          <span class="rating-pill"><?= number_format((float)$product['rating_avg'], 1) ?> ★</span>
          <span><?= (int)$product['rating_count'] ?> verified student rating<?= (int)$product['rating_count'] === 1 ? '' : 's' ?></span>
          <?php if (!empty($product['badge'])): ?>
            <span class="badge badge-cyan"><?= e($product['badge']) ?></span>
          <?php endif; ?>
        </div>

        <p style="color:var(--text-1);margin:0 0 14px;font-size:14.5px"><?= e($product['short_desc']) ?></p>

        <div class="pdp-price-box">
          <span class="price-now"><?= inr($product['price']) ?></span>
          <?php if ($off > 0): ?>
            <span class="price-mrp"><?= inr($product['mrp']) ?></span>
            <span class="pdp-save">Save <?= inr((float)$product['mrp'] - (float)$product['price']) ?> (<?= $off ?>% off)</span>
          <?php endif; ?>
          <div style="width:100%;font-size:12px;color:var(--text-2)">
            Inclusive of student pricing · Extra 10% off with coupon <code class="text-cyan">ECE10</code>
          </div>
        </div>

        <div style="margin-bottom:14px">
          <?php if ($stockNum <= 0): ?>
            <span class="stock-dot stock-out">Currently Out of Stock</span>
          <?php elseif ($stockNum <= 10): ?>
            <span class="stock-dot stock-low">Hurry! Only <?= $stockNum ?> units left in lab hub</span>
          <?php else: ?>
            <span class="stock-dot stock-in">In Stock — <?= $stockNum ?> units ready to ship</span>
          <?php endif; ?>
        </div>

        <div class="pdp-actions">
          <div class="qty-stepper" aria-label="Quantity selector">
            <button type="button" id="qtyMinus">−</button>
            <input type="number" id="pdpQty" value="1" min="1" max="<?= max(1, $stockNum) ?>">
            <button type="button" id="qtyPlus">+</button>
          </div>
          <button type="button" class="btn btn-outline-cyan btn-lg" style="flex:1" data-add-cart="<?= $pid ?>" data-qty-target="pdpQty" <?= $stockNum <= 0 ? 'disabled' : '' ?>>
            <?= icon_svg('cart', 18) ?> Add to Cart
          </button>
          <button type="button" class="btn btn-primary btn-lg" style="flex:1" data-add-cart="<?= $pid ?>" data-qty-target="pdpQty" data-buy-now="1" <?= $stockNum <= 0 ? 'disabled' : '' ?>>
            <?= icon_svg('zap', 18) ?> Buy Now
          </button>
        </div>

        <div style="font-size:14px;color:var(--text-1);line-height:1.7;margin-top:14px">
          <?= nl2br(e($product['description'])) ?>
        </div>

        <div class="pdp-highlights">
          <div class="pdp-hl"><?= icon_svg('truck', 18) ?><div><strong>Free delivery above ₹499</strong><br><span class="muted">Direct hostel / dept lab drop</span></div></div>
          <div class="pdp-hl"><?= icon_svg('key', 18) ?><div><strong>In-App OTP Security</strong><br><span class="muted">4-digit PIN inside My Orders</span></div></div>
          <div class="pdp-hl"><?= icon_svg('rotate', 18) ?><div><strong>7-Day Replacement</strong><br><span class="muted">Easy DOA component swap</span></div></div>
          <div class="pdp-hl"><?= icon_svg('shield', 18) ?><div><strong>QC Bench Tested</strong><br><span class="muted">ESD-safe anti-static packaging</span></div></div>
        </div>
      </div>
    </div>

    <!-- Technical Specifications Table -->
    <div class="glass-card specs-card">
      <div class="section-head" style="margin-bottom:14px">
        <div>
          <h2>Technical Specifications</h2>
          <p>Verified electrical, mechanical &amp; interface parameters.</p>
        </div>
        <span class="badge badge-cyan mono"><?= e($product['dimensions_mm']) ?></span>
      </div>
      <table class="specs-table">
        <tbody>
          <?php foreach ($specs as $k => $v): ?>
            <tr>
              <th><?= e((string)$k) ?></th>
              <td><?= e((string)$v) ?></td>
            </tr>
          <?php endforeach; ?>
          <tr>
            <th>Physical Dimensions</th>
            <td><?= e($product['dimensions_mm']) ?></td>
          </tr>
        </tbody>
      </table>

      <?php if ($pinouts): ?>
        <h3 style="margin:26px 0 8px;font-size:17px">Quick Pinout Reference</h3>
        <div class="pinout-grid">
          <?php foreach ($pinouts as $pin): ?>
            <div class="pin-card">
              <strong><?= e($pin['pin'] ?? '') ?> <span class="badge badge-muted" style="font-size:9.5px;margin-left:4px"><?= e($pin['type'] ?? '') ?></span></strong>
              <span><?= e($pin['desc'] ?? '') ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Student Reviews -->
    <div class="glass-card specs-card" id="reviews">
      <div class="section-head">
        <div>
          <h2>Student Reviews</h2>
          <p><?= count($reviews) ?> review<?= count($reviews) === 1 ? '' : 's' ?> from ECE &amp; EEE builders.</p>
        </div>
        <span class="rating-pill" style="font-size:15px;padding:5px 12px"><?= number_format((float)$product['rating_avg'], 1) ?> ★</span>
      </div>

      <?php if ($reviews): ?>
        <div>
          <?php foreach ($reviews as $rev): ?>
            <article class="review-item">
              <div class="review-head">
                <span class="rating-pill"><?= (int)$rev['rating'] ?> ★</span>
                <strong><?= e($rev['title']) ?></strong>
                <?php if ((int)$rev['is_verified'] === 1): ?>
                  <span class="badge badge-success" style="font-size:10.5px">Verified Student</span>
                <?php endif; ?>
              </div>
              <p style="margin:6px 0;color:var(--text-1);font-size:14px"><?= e($rev['comment']) ?></p>
              <small class="muted"><?= e($rev['user_name']) ?> · <?= date('d M Y', strtotime($rev['created_at'])) ?></small>
            </article>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="muted">No reviews yet. Be the first student to share your lab experience!</p>
      <?php endif; ?>

      <div style="margin-top:24px;padding-top:20px;border-top:1px solid var(--border)">
        <h3 style="margin:0 0 12px;font-size:16px">Write a Review</h3>
        <?php if (is_logged_in()): ?>
          <form id="reviewForm">
            <input type="hidden" name="product_id" value="<?= $pid ?>">
            <div class="form-row">
              <div class="field">
                <label>Rating</label>
                <select name="rating" class="select">
                  <option value="5">5 ★ — Excellent</option>
                  <option value="4">4 ★ — Good</option>
                  <option value="3">3 ★ — Average</option>
                  <option value="2">2 ★ — Needs Work</option>
                  <option value="1">1 ★ — Defective</option>
                </select>
              </div>
              <div class="field">
                <label>Headline</label>
                <input type="text" name="title" class="input" required maxlength="120" placeholder="e.g. Clean pins, worked in lab">
              </div>
            </div>
            <div class="field">
              <label>Your Experience</label>
              <textarea name="comment" class="textarea" required placeholder="How did it perform in your project or exam?"></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Submit Review</button>
          </form>
        <?php else: ?>
          <p class="muted" style="font-size:14px">
            <a href="<?= e(app_url('login.php?next=' . urlencode($_SERVER['REQUEST_URI']))) ?>" class="text-cyan" style="font-weight:600">Sign in with Google</a> to post a verified review.
          </p>
        <?php endif; ?>
      </div>
    </div>

    <!-- Related Products -->
    <?php if ($related): ?>
      <section class="section" style="padding-bottom:0">
        <div class="section-head">
          <h2>More in <?= e($product['category_name']) ?></h2>
        </div>
        <div class="product-grid">
          <?php foreach ($related as $p): ?>
            <?php require __DIR__ . '/includes/product_card.php'; ?>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
  </div>
</section>

<!-- Zoom Lightbox -->
<div class="lightbox" id="imageLightbox" hidden>
  <button type="button" class="lightbox-close" id="lightboxClose" aria-label="Close zoom">&times;</button>
  <div style="text-align:center">
    <img src="" alt="" id="lightboxImg">
    <p id="lightboxCaption" class="mono text-cyan" style="margin-top:12px;font-size:13px"></p>
  </div>
</div>

<script>
  document.getElementById('reviewForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const fd = new FormData(e.target);
    const data = await window.vkFetch('api/reviews.php', {
      method: 'POST',
      body: {
        product_id: Number(fd.get('product_id')),
        rating: Number(fd.get('rating')),
        title: String(fd.get('title') || ''),
        comment: String(fd.get('comment') || ''),
      },
    });
    if (data.ok) {
      window.vkToast(data.message, 'success');
      setTimeout(() => location.reload(), 650);
    } else {
      window.vkToast(data.error || 'Could not post review.', 'error');
    }
  });
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
