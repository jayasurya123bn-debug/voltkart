<?php
/**
 * VoltKart - Filterable Catalog Page
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$pdo = get_db();
$categories = get_categories();

$q = trim((string)($_GET['q'] ?? ''));
$catSlug = trim((string)($_GET['category'] ?? ''));
$maxPrice = isset($_GET['max_price']) && is_numeric($_GET['max_price']) && (float)$_GET['max_price'] > 0 ? (float)$_GET['max_price'] : 0.0;
$inStock = isset($_GET['in_stock']) && $_GET['in_stock'] === '1';
$sort = (string)($_GET['sort'] ?? 'featured');

$where = ['p.is_active = 1'];
$params = [];

if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(p.name LIKE ? OR p.sku LIKE ? OR p.brand LIKE ? OR p.short_desc LIKE ? OR c.name LIKE ?)';
    array_push($params, $like, $like, $like, $like, $like);
}
if ($catSlug !== '') {
    $where[] = 'c.slug = ?';
    $params[] = $catSlug;
}
if ($maxPrice > 0) {
    $where[] = 'p.price <= ?';
    $params[] = $maxPrice;
}
if ($inStock) {
    $where[] = 'p.stock > 0';
}

$orderBy = match ($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'rating'     => 'p.rating_avg DESC, p.rating_count DESC',
    'newest'     => 'p.id DESC',
    default      => 'p.is_featured DESC, p.rating_avg DESC, p.id ASC',
};

$sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
        (SELECT pi.image_url FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1) AS image
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY $orderBy";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$activeCat = null;
foreach ($categories as $c) {
    if ($c['slug'] === $catSlug) $activeCat = $c;
}

$pageTitle = $activeCat ? $activeCat['name'] : ($q ? "Search: $q" : 'All Components');
require __DIR__ . '/includes/header.php';
?>

<section class="section">
  <div class="container">
    <nav class="breadcrumb">
      <a href="<?= e(app_url('index.php')) ?>">Home</a><span>/</span>
      <span><?= e($activeCat ? $activeCat['name'] : 'Catalog') ?></span>
    </nav>

    <div class="catalog-layout">
      <!-- Sidebar Filters -->
      <aside class="glass-card filter-sidebar">
        <div class="filter-group">
          <h4>Categories</h4>
          <div class="filter-list">
            <a href="<?= e(app_url('products.php')) ?>" class="<?= $catSlug === '' ? 'active' : '' ?>">
              <span>All Components</span>
            </a>
            <?php foreach ($categories as $cat): ?>
              <a href="<?= e(app_url('products.php?' . http_build_query(array_filter(['category' => $cat['slug'], 'q' => $q, 'max_price' => $maxPrice ?: null, 'in_stock' => $inStock ? '1' : null, 'sort' => $sort !== 'featured' ? $sort : null])))) ?>" class="<?= $catSlug === $cat['slug'] ? 'active' : '' ?>">
                <span><?= e($cat['name']) ?></span>
                <span class="muted"><?= (int)$cat['product_count'] ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>

        <form method="get" action="<?= e(app_url('products.php')) ?>">
          <?php if ($catSlug): ?><input type="hidden" name="category" value="<?= e($catSlug) ?>"><?php endif; ?>
          <?php if ($q): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>

          <div class="filter-group">
            <h4>Max Price (₹)</h4>
            <input type="number" name="max_price" class="input" min="0" step="50" placeholder="e.g. 500" value="<?= $maxPrice > 0 ? (int)$maxPrice : '' ?>">
          </div>

          <div class="filter-group">
            <h4>Availability</h4>
            <label style="display:flex;align-items:center;gap:9px;font-size:13.5px;cursor:pointer">
              <input type="checkbox" name="in_stock" value="1" <?= $inStock ? 'checked' : '' ?>>
              In Stock Only
            </label>
          </div>

          <div class="filter-group">
            <h4>Sort By</h4>
            <select name="sort" class="select">
              <option value="featured" <?= $sort === 'featured' ? 'selected' : '' ?>>Featured</option>
              <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
              <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
              <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Highest Rated</option>
              <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
            </select>
          </div>

          <button type="submit" class="btn btn-primary btn-block btn-sm">Apply Filters</button>
          <?php if ($q || $catSlug || $maxPrice > 0 || $inStock || $sort !== 'featured'): ?>
            <a href="<?= e(app_url('products.php')) ?>" class="btn btn-secondary btn-block btn-sm" style="margin-top:8px">Reset All</a>
          <?php endif; ?>
        </form>
      </aside>

      <!-- Results Grid -->
      <div>
        <div class="section-head">
          <div>
            <h2><?= e($activeCat ? $activeCat['name'] : ($q ? 'Search Results for “' . $q . '”' : 'All Electronic Components')) ?></h2>
            <p><?= count($products) ?> component<?= count($products) === 1 ? '' : 's' ?> found</p>
          </div>
        </div>

        <?php if ($products): ?>
          <div class="product-grid" style="grid-template-columns:repeat(auto-fill,minmax(230px,1fr))">
            <?php foreach ($products as $p): ?>
              <?php require __DIR__ . '/includes/product_card.php'; ?>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="glass-card empty-state">
            <div class="empty-icon">🔍</div>
            <h3>No matching components</h3>
            <p>Try broadening your price filter or searching a different keyword like <code>ESP32</code> or <code>sensor</code>.</p>
            <a href="<?= e(app_url('products.php')) ?>" class="btn btn-primary">Show All Components</a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
