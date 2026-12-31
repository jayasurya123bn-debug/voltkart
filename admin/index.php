<?php
/**
 * VoltKart - Complete Admin Dashboard
 * Tabs: Overview, Products (5-angle URL manager), Orders (+ auto OTP), Returns, Users & Roles
 */
declare(strict_types=1);
require_once __DIR__ . '/../includes/functions.php';

$admin = require_role(['admin']);
$pdo = get_db();

$categories = get_categories();

// KPIs
$revenue = (float)$pdo->query('SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != "Cancelled"')->fetchColumn();
$orderCount = (int)$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$lowStock = (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1 AND stock <= 10')->fetchColumn();
$pendingReturns = (int)$pdo->query('SELECT COUNT(*) FROM returns WHERE status = "Requested"')->fetchColumn();

// Products with images map
$products = $pdo->query('SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id WHERE p.is_active = 1 ORDER BY p.id DESC')->fetchAll();
$imgStmt = $pdo->prepare('SELECT angle_type, image_url FROM product_images WHERE product_id = ?');
foreach ($products as &$p) {
    $imgStmt->execute([(int)$p['id']]);
    $imgs = [];
    foreach ($imgStmt->fetchAll() as $im) {
        $imgs[$im['angle_type']] = $im['image_url'];
    }
    $p['angles'] = $imgs;
}
unset($p);

// Orders
$orders = $pdo->query('SELECT o.*, dp.name AS partner_name, u.email AS student_email
    FROM orders o
    JOIN users u ON u.id = o.user_id
    LEFT JOIN users dp ON dp.id = o.delivery_partner_id
    ORDER BY o.id DESC')->fetchAll();

// Delivery Partners
$partners = $pdo->query('SELECT id, name, email, phone FROM users WHERE role = "delivery" ORDER BY name ASC')->fetchAll();

// Returns
$returns = $pdo->query('SELECT r.*, o.order_number, oi.product_name, u.name AS student_name
    FROM returns r
    JOIN orders o ON o.id = r.order_id
    JOIN users u ON u.id = r.user_id
    LEFT JOIN order_items oi ON oi.id = r.order_item_id
    ORDER BY r.id DESC')->fetchAll();

// Users
$users = $pdo->query('SELECT id, name, email, phone, role, created_at FROM users ORDER BY id ASC')->fetchAll();

$pageTitle = 'Admin Dashboard';
$extraScripts = ['assets/js/admin.js'];
require __DIR__ . '/../includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <div>
        <h1><?= icon_svg('shield', 24) ?> Admin Dashboard</h1>
        <p>Manage inventory, 5-angle sliders, delivery assignments, OTP dispatch &amp; return requests.</p>
      </div>
      <button type="button" class="btn btn-primary btn-sm" id="addProductBtn">
        <?= icon_svg('plus', 16) ?> Add Product
      </button>
    </div>

    <!-- KPIs -->
    <div class="kpi-grid">
      <div class="glass-card kpi-card"><span>Total Revenue</span><strong class="text-cyan"><?= inr($revenue) ?></strong></div>
      <div class="glass-card kpi-card"><span>Total Orders</span><strong><?= $orderCount ?></strong></div>
      <div class="glass-card kpi-card"><span>Low Stock (≤10)</span><strong class="text-warning"><?= $lowStock ?></strong></div>
      <div class="glass-card kpi-card"><span>Pending Returns</span><strong class="text-danger"><?= $pendingReturns ?></strong></div>
    </div>

    <!-- Tabs -->
    <div class="tab-bar" role="tablist">
      <button type="button" class="tab-btn active" data-tab="orders"><?= icon_svg('package', 16) ?> Orders &amp; OTP (<?= count($orders) ?>)</button>
      <button type="button" class="tab-btn" data-tab="products"><?= icon_svg('cpu', 16) ?> Products (<?= count($products) ?>)</button>
      <button type="button" class="tab-btn" data-tab="returns"><?= icon_svg('rotate', 16) ?> Returns (<?= count($returns) ?>)</button>
      <button type="button" class="tab-btn" data-tab="users"><?= icon_svg('user', 16) ?> Users &amp; Roles (<?= count($users) ?>)</button>
    </div>

    <!-- ORDERS TAB -->
    <div class="tab-panel active" id="tab-orders">
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Order #</th>
              <th>Student</th>
              <th>Total / Pay</th>
              <th>Status</th>
              <th>Delivery Partner</th>
              <th>In-App OTP</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $ord): ?>
              <tr data-order-row="<?= (int)$ord['id'] ?>">
                <td>
                  <strong class="mono text-cyan"><?= e($ord['order_number']) ?></strong><br>
                  <small class="muted"><?= date('d M, H:i', strtotime($ord['created_at'])) ?></small>
                </td>
                <td>
                  <strong><?= e($ord['shipping_name']) ?></strong><br>
                  <small class="muted"><?= e($ord['shipping_phone']) ?> · <?= e($ord['shipping_city']) ?></small>
                </td>
                <td>
                  <strong class="mono"><?= inr($ord['total_amount']) ?></strong><br>
                  <small class="muted"><?= e($ord['payment_method']) ?> · <?= e($ord['payment_status']) ?></small>
                </td>
                <td>
                  <select class="select" data-order-status style="min-width:150px;padding:7px 9px;font-size:12.5px">
                    <?php foreach (['Order Placed', 'Confirmed', 'Packed', 'Out for Delivery', 'Delivered', 'Cancelled'] as $st): ?>
                      <option value="<?= e($st) ?>" <?= $ord['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td>
                  <select class="select" data-order-partner style="min-width:150px;padding:7px 9px;font-size:12.5px">
                    <option value="">Unassigned</option>
                    <?php foreach ($partners as $dp): ?>
                      <option value="<?= (int)$dp['id'] ?>" <?= (int)$ord['delivery_partner_id'] === (int)$dp['id'] ? 'selected' : '' ?>><?= e($dp['name']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </td>
                <td>
                  <?php if (!empty($ord['delivery_otp'])): ?>
                    <span class="badge badge-cyan mono" data-otp-cell><?= e($ord['delivery_otp']) ?></span>
                    <button type="button" class="btn btn-secondary btn-sm" data-regen-otp="<?= (int)$ord['id'] ?>" title="Regenerate OTP" style="padding:4px 7px;margin-left:4px">↻</button>
                  <?php else: ?>
                    <span class="muted mono" data-otp-cell style="font-size:12px">Auto on dispatch</span>
                  <?php endif; ?>
                </td>
                <td>
                  <button type="button" class="btn btn-primary btn-sm" data-save-order="<?= (int)$ord['id'] ?>">Save</button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- PRODUCTS TAB -->
    <div class="tab-panel" id="tab-products">
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>SKU</th>
              <th>Category</th>
              <th>Price / MRP</th>
              <th>Stock</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($products as $p):
              $thumb = $p['angles']['top'] ?? 'assets/images/products/arduino-uno.jpg';
            ?>
              <tr>
                <td>
                  <div style="display:flex;align-items:center;gap:12px">
                    <img src="<?= e(asset_url($thumb)) ?>" alt="" class="tbl-thumb">
                    <div>
                      <strong><?= e(mb_strimwidth($p['name'], 0, 42, '…')) ?></strong><br>
                      <small class="muted"><?= e($p['brand']) ?><?= !empty($p['badge']) ? ' · ' . e($p['badge']) : '' ?></small>
                    </div>
                  </div>
                </td>
                <td class="mono" style="font-size:12.5px"><?= e($p['sku']) ?></td>
                <td><?= e($p['category_name']) ?></td>
                <td class="mono">
                  <strong><?= inr($p['price']) ?></strong><br>
                  <small class="muted" style="text-decoration:line-through"><?= inr($p['mrp']) ?></small>
                </td>
                <td>
                  <span class="badge <?= (int)$p['stock'] <= 0 ? 'badge-danger' : ((int)$p['stock'] <= 10 ? 'badge-amber' : 'badge-success') ?>">
                    <?= (int)$p['stock'] ?> units
                  </span>
                </td>
                <td>
                  <div style="display:flex;gap:6px">
                    <button type="button" class="btn btn-secondary btn-sm" data-edit-product='<?= e(json_encode($p, JSON_UNESCAPED_SLASHES)) ?>'>Edit</button>
                    <button type="button" class="btn btn-danger btn-sm" data-delete-product="<?= (int)$p['id'] ?>" data-name="<?= e($p['name']) ?>">Delete</button>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- RETURNS TAB -->
    <div class="tab-panel" id="tab-returns">
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Request #</th>
              <th>Order / Student</th>
              <th>Item &amp; Issue</th>
              <th>Status</th>
              <th>Admin Note</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!$returns): ?>
              <tr><td colspan="6" style="text-align:center;padding:30px" class="muted">No return requests yet.</td></tr>
            <?php else: ?>
              <?php foreach ($returns as $ret): ?>
                <tr data-return-row="<?= (int)$ret['id'] ?>">
                  <td class="mono text-cyan"><strong><?= e($ret['return_number']) ?></strong></td>
                  <td>
                    <span class="mono"><?= e($ret['order_number']) ?></span><br>
                    <small class="muted"><?= e($ret['student_name']) ?></small>
                  </td>
                  <td style="max-width:260px">
                    <strong><?= e($ret['request_type']) ?>:</strong> <?= e($ret['product_name'] ?: 'Order Item') ?><br>
                    <small class="muted"><?= e($ret['reason']) ?> — <?= e($ret['details']) ?></small>
                  </td>
                  <td>
                    <select class="select" data-return-status style="padding:7px 9px;font-size:12.5px">
                      <?php foreach (['Requested', 'Approved', 'Rejected', 'Picked Up', 'Completed'] as $rst): ?>
                        <option value="<?= e($rst) ?>" <?= $ret['status'] === $rst ? 'selected' : '' ?>><?= e($rst) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </td>
                  <td>
                    <input type="text" class="input" data-return-note value="<?= e($ret['admin_note'] ?? '') ?>" placeholder="Optional remark" style="padding:7px 9px;font-size:12.5px;min-width:170px">
                  </td>
                  <td>
                    <button type="button" class="btn btn-primary btn-sm" data-save-return="<?= (int)$ret['id'] ?>">Update</button>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- USERS & ROLES TAB -->
    <div class="tab-panel" id="tab-users">
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Joined</th><th>Action</th></tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
              <tr data-user-row="<?= (int)$u['id'] ?>">
                <td class="mono">#<?= (int)$u['id'] ?></td>
                <td><strong><?= e($u['name']) ?></strong></td>
                <td class="muted"><?= e($u['email']) ?></td>
                <td>
                  <select class="select" data-user-role style="padding:6px 9px;font-size:12.5px;min-width:120px">
                    <option value="customer" <?= $u['role'] === 'customer' ? 'selected' : '' ?>>Customer (Student)</option>
                    <option value="delivery" <?= $u['role'] === 'delivery' ? 'selected' : '' ?>>Delivery Partner</option>
                    <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                  </select>
                </td>
                <td class="muted mono" style="font-size:12px"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
                <td>
                  <button type="button" class="btn btn-outline-cyan btn-sm" data-save-role="<?= (int)$u['id'] ?>">Save Role</button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<!-- Add / Edit Product Modal -->
<div class="modal-backdrop" id="productModal" hidden>
  <div class="modal-panel">
    <div class="modal-head">
      <h3 id="productModalTitle">Add New Product</h3>
      <button type="button" class="icon-btn" id="closeProductModal">&times;</button>
    </div>
    <form id="productForm">
      <input type="hidden" name="id" id="prodId" value="0">
      <div class="form-row">
        <div class="field">
          <label>Product Name *</label>
          <input type="text" name="name" id="prodName" class="input" required placeholder="e.g. NodeMCU ESP8266 CP2102">
        </div>
        <div class="field">
          <label>SKU *</label>
          <input type="text" name="sku" id="prodSku" class="input mono" required placeholder="e.g. VK-MCU-017">
        </div>
      </div>
      <div class="form-row-3">
        <div class="field">
          <label>Category *</label>
          <select name="category_id" id="prodCat" class="select" required>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int)$cat['id'] ?>"><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label>Brand</label>
          <input type="text" name="brand" id="prodBrand" class="input" value="VoltKart Lab">
        </div>
        <div class="field">
          <label>Badge (Optional)</label>
          <input type="text" name="badge" id="prodBadge" class="input" placeholder="e.g. New Arrival">
        </div>
      </div>
      <div class="form-row-3">
        <div class="field">
          <label>Selling Price (₹) *</label>
          <input type="number" step="0.01" name="price" id="prodPrice" class="input mono" required>
        </div>
        <div class="field">
          <label>MRP (₹)</label>
          <input type="number" step="0.01" name="mrp" id="prodMrp" class="input mono">
        </div>
        <div class="field">
          <label>Stock Qty *</label>
          <input type="number" name="stock" id="prodStock" class="input mono" value="25" required>
        </div>
      </div>
      <div class="field">
        <label>Short Summary *</label>
        <input type="text" name="short_desc" id="prodShort" class="input" required>
      </div>
      <div class="field">
        <label>Full Description</label>
        <textarea name="description" id="prodDesc" class="textarea"></textarea>
      </div>
      <div class="form-row">
        <div class="field">
          <label>Dimensions (mm)</label>
          <input type="text" name="dimensions_mm" id="prodDims" class="input mono" value="50 × 30 × 12 mm">
        </div>
        <div class="field" style="justify-content:flex-end">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer;margin-bottom:10px">
            <input type="checkbox" name="is_featured" id="prodFeatured" value="1">
            Feature on Home Page
          </label>
        </div>
      </div>

      <h4 style="margin:14px 0 8px;font-size:13px;font-family:var(--font-mono);color:var(--cyan-2);text-transform:uppercase">
        Multi-Angle Slider URLs (Leave blank for auto PCB/Pinout blueprints)
      </h4>
      <div class="form-row">
        <div class="field"><label>Top View URL</label><input type="text" name="img_top" id="imgTop" class="input" placeholder="assets/images/products/esp32-devkit.jpg"></div>
        <div class="field"><label>Bottom View URL</label><input type="text" name="img_bottom" id="imgBottom" class="input" placeholder="Optional custom URL"></div>
        <div class="field"><label>Side Profile URL</label><input type="text" name="img_side" id="imgSide" class="input" placeholder="Optional custom URL"></div>
        <div class="field"><label>Pinout Diagram URL</label><input type="text" name="img_pinout" id="imgPinout" class="input" placeholder="Optional custom URL"></div>
      </div>
      <div class="field"><label>In-Context Usage URL</label><input type="text" name="img_context" id="imgContext" class="input" placeholder="Optional custom URL"></div>

      <div class="field">
        <label>Technical Specifications (JSON key:value pairs)</label>
        <textarea name="specs_json" id="prodSpecs" class="textarea mono" style="font-size:12px">{"Operating Voltage":"5V DC","Connectivity":"UART / I2C / SPI","Compatibility":"Arduino IDE, ESP32"}</textarea>
      </div>

      <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px">
        <button type="button" class="btn btn-secondary" id="cancelProductBtn">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Product</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
