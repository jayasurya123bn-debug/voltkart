<?php
/**
 * VoltKart - Core Helper Functions, Security, Auth Guards & Formatters
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

/** Escape HTML output safely */
function e(?string $value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/** Format Indian Rupee amount */
function inr(float|int|string $amount): string {
    $num = (float)$amount;
    $formatted = number_format($num, ($num == floor($num)) ? 0 : 2);
    return APP_CURRENCY . $formatted;
}

/** Discount percentage helper */
function discount_pct(float|int|string $price, float|int|string $mrp): int {
    $p = (float)$price;
    $m = (float)$mrp;
    if ($m <= $p || $m <= 0) {
        return 0;
    }
    return (int)round((($m - $p) / $m) * 100);
}

/** CSRF Token management */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token = null): bool {
    $provided = $token ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? ''));
    return is_string($provided)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $provided);
}

function require_csrf_json(): void {
    if (!verify_csrf()) {
        json_response(['ok' => false, 'error' => 'Invalid security token. Please refresh the page.'], 403);
    }
}

/** Standardized JSON API response */
function json_response(array $payload, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/** Read JSON body safely */
function get_json_input(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

/** Current authenticated user from session (re-synced lightly when requested) */
function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool {
    return !empty($_SESSION['user']['id']);
}

function has_role(string ...$roles): bool {
    $user = current_user();
    if (!$user) {
        return false;
    }
    return in_array($user['role'] ?? '', $roles, true);
}

function refresh_session_user(): ?array {
    if (empty($_SESSION['user']['id'])) {
        return null;
    }
    $stmt = get_db()->prepare('SELECT id, google_uid, name, email, avatar_url, phone, role, default_address, city, state, pincode FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user']['id']]);
    $row = $stmt->fetch();
    if (!$row) {
        unset($_SESSION['user']);
        return null;
    }
    $_SESSION['user'] = $row;
    return $row;
}

/** Route Guards */
function require_login(bool $isJson = false): array {
    $user = current_user();
    if (!$user) {
        if ($isJson) {
            json_response(['ok' => false, 'error' => 'Please sign in with Google to continue.', 'auth_required' => true], 401);
        }
        $next = $_SERVER['REQUEST_URI'] ?? app_url('index.php');
        header('Location: ' . app_url('login.php?next=' . urlencode($next)));
        exit;
    }
    return $user;
}

function require_role(array $allowedRoles, bool $isJson = false): array {
    $user = require_login($isJson);
    $fresh = refresh_session_user() ?? $user;
    if (!in_array($fresh['role'], $allowedRoles, true)) {
        if ($isJson) {
            json_response(['ok' => false, 'error' => 'Access denied for your account role.'], 403);
        }
        http_response_code(403);
        $pageTitle = 'Access Denied';
        require __DIR__ . '/header.php';
        echo '<section class="container section"><div class="glass-card empty-state"><div class="empty-icon">🔒</div><h2>Restricted Portal</h2><p>Your account (<code>' . e($fresh['email']) . '</code>, role: <strong>' . e($fresh['role']) . '</strong>) does not have permission to open this portal.</p><a class="btn btn-primary" href="' . e(app_url('index.php')) . '">Back to Store</a></div></section>';
        require __DIR__ . '/footer.php';
        exit;
    }
    return $fresh;
}

/** Fetch all categories with product counts */
function get_categories(): array {
    $sql = 'SELECT c.*, COUNT(p.id) AS product_count
            FROM categories c
            LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
            GROUP BY c.id
            ORDER BY c.sort_order ASC, c.name ASC';
    return get_db()->query($sql)->fetchAll();
}

/** Fetch cart badge count for logged-in user */
function get_cart_count(): int {
    $user = current_user();
    if (!$user) {
        return 0;
    }
    $stmt = get_db()->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?');
    $stmt->execute([(int)$user['id']]);
    return (int)$stmt->fetchColumn();
}

/** Fetch primary image URL for a product ID */
function get_product_primary_image(int $productId): string {
    $stmt = get_db()->prepare('SELECT image_url FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC LIMIT 1');
    $stmt->execute([$productId]);
    $url = $stmt->fetchColumn();
    return $url ? (string)$url : 'assets/images/products/arduino-uno.jpg';
}

/** Calculate order totals consistently (server-authoritative) */
function calculate_totals(float $subtotal, ?string $couponCode = null): array {
    $discount = 0.0;
    $appliedCoupon = null;
    if ($couponCode && strtoupper(trim($couponCode)) === STUDENT_COUPON_CODE) {
        $discount = round($subtotal * STUDENT_COUPON_DISCOUNT, 2);
        $appliedCoupon = STUDENT_COUPON_CODE;
    }
    $afterDiscount = max(0.0, $subtotal - $discount);
    $shipping = ($afterDiscount <= 0 || $afterDiscount >= FREE_SHIPPING_THRESHOLD) ? 0.0 : STANDARD_SHIPPING_FEE;
    $gst = round($afterDiscount * GST_RATE, 2);
    $total = round($afterDiscount + $shipping + $gst, 2);

    return [
        'subtotal'        => round($subtotal, 2),
        'discount_amount' => $discount,
        'coupon_code'     => $appliedCoupon,
        'shipping_fee'    => $shipping,
        'gst_amount'      => $gst,
        'total_amount'    => $total,
    ];
}

/** Generate clean unique order / return number */
function generate_order_number(string $prefix = 'VK'): string {
    return $prefix . '-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
}

/** Generate cryptographically random 4-digit delivery OTP (zero SMS/SMTP cost) */
function generate_delivery_otp(): string {
    return (string)random_int(1000, 9999);
}

/** Slugify product / category name */
function slugify(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'item-' . substr(bin2hex(random_bytes(3)), 0, 6);
}

/** Crisp inline SVG icons (Lucide-style, zero external icon font needed!) */
function icon_svg(string $name, int $size = 18, string $class = ''): string {
    $paths = [
        'cpu' => '<rect x="4" y="4" width="16" height="16" rx="2"/><rect x="9" y="9" width="6" height="6"/><path d="M9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3"/>',
        'activity' => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
        'cog' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.604.852.997 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'cable' => '<path d="M17 21v-2a1 1 0 0 1-1-1v-1a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v1a1 1 0 0 1-1 1M19 15V6.5a1 1 0 0 0-7 0v11a1 1 0 0 1-7 0V9M2 6a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v1a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1z"/>',
        'gauge' => '<path d="M12 14l4-4"/><path d="M3.34 19a10 10 0 1 1 17.32 0"/>',
        'flame' => '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>',
        'layers' => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'cart' => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>',
        'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/>',
        'truck' => '<rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'package' => '<path d="M16.5 9.4l-9-5.19M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>',
        'rotate' => '<polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/>',
        'check' => '<polyline points="20 6 9 17 4 12"/>',
        'star' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'zap' => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
        'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
        'key' => '<path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/>',
        'trash' => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6m3 0V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2"/>',
        'plus' => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'edit' => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'arrow-right' => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
        'menu' => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'chevron-left' => '<polyline points="15 18 9 12 15 6"/>',
        'chevron-right' => '<polyline points="9 18 15 12 9 6"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'copy' => '<rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'printer' => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
    ];
    $d = $paths[$name] ?? $paths['cpu'];
    $cls = $class ? ' class="' . e($class) . '"' : '';
    return '<svg' . $cls . ' xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $d . '</svg>';
}

/** Order status badge class */
function status_badge_class(string $status): string {
    return match ($status) {
        'Order Placed'     => 'badge-info',
        'Confirmed'        => 'badge-cyan',
        'Packed'           => 'badge-amber',
        'Out for Delivery' => 'badge-pulse',
        'Delivered'        => 'badge-success',
        'Approved'         => 'badge-cyan',
        'Completed'        => 'badge-success',
        'Picked Up'        => 'badge-amber',
        'Rejected', 'Cancelled' => 'badge-danger',
        default            => 'badge-muted',
    };
}

/** Timeline steps constant */
function order_steps(): array {
    return ['Order Placed', 'Confirmed', 'Packed', 'Out for Delivery', 'Delivered'];
}

/** Fetch user avatar initials fallback */
function user_initials(string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: ['U'];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $initials .= strtoupper(substr($p, 0, 1));
    }
    return $initials ?: 'V';
}
