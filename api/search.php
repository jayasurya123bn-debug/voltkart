<?php
/**
 * VoltKart - Smart Live AJAX Search & Filter API
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$q = trim((string)($_GET['q'] ?? ''));
$categorySlug = trim((string)($_GET['category'] ?? ''));
$inStock = (int)($_GET['in_stock'] ?? 0) === 1;
$maxPrice = isset($_GET['max_price']) && is_numeric($_GET['max_price']) ? (float)$_GET['max_price'] : 0.0;
$limit = max(1, min(40, (int)($_GET['limit'] ?? 12)));

$where = ['p.is_active = 1'];
$params = [];

if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(p.name LIKE ? OR p.sku LIKE ? OR p.brand LIKE ? OR p.short_desc LIKE ? OR c.name LIKE ?)';
    array_push($params, $like, $like, $like, $like, $like);
}

if ($categorySlug !== '') {
    $where[] = 'c.slug = ?';
    $params[] = $categorySlug;
}

if ($inStock) {
    $where[] = 'p.stock > 0';
}

if ($maxPrice > 0) {
    $where[] = 'p.price <= ?';
    $params[] = $maxPrice;
}

$sql = 'SELECT p.id, p.sku, p.name, p.slug, p.brand, p.price, p.mrp, p.stock, p.badge, p.rating_avg, p.rating_count,
               c.name AS category_name, c.slug AS category_slug,
               (SELECT pi.image_url FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.sort_order ASC, pi.id ASC LIMIT 1) AS image
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY p.is_featured DESC, p.rating_avg DESC, p.id DESC
        LIMIT ' . $limit;

$stmt = get_db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

foreach ($products as &$p) {
    $p['id'] = (int)$p['id'];
    $p['price'] = (float)$p['price'];
    $p['mrp'] = (float)$p['mrp'];
    $p['stock'] = (int)$p['stock'];
    $p['image'] = $p['image'] ?: 'assets/images/products/arduino-uno.jpg';
}

json_response(['ok' => true, 'products' => $products]);
