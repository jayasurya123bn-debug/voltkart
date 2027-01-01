<?php
/**
 * VoltKart - Global Header Layout
 */
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

$pageTitle = isset($pageTitle) ? $pageTitle . ' · ' . APP_NAME : APP_NAME . ' · ECE & EEE Electronics Store';
$pageDesc = $pageDesc ?? 'Flipkart-style electronics store for ECE & EEE engineering students. Arduino, ESP32, STM32, sensors, multimeters, soldering kits with in-app delivery OTP.';
$user = current_user();
$cartCount = get_cart_count();
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$inSubdir = preg_match('#/(admin|delivery)/#', $_SERVER['PHP_SELF'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($pageDesc) ?>">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <meta name="base-url" content="<?= e(BASE_URL) ?>">
  <meta name="theme-color" content="#059669">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Nunito+Sans:wght@400;500;600;700;800&family=Rubik:wght@500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(app_url('assets/css/style.css')) ?>">
</head>
<body class="<?= $inSubdir ? 'portal-body' : '' ?>" data-logged-in="<?= $user ? '1' : '0' ?>">

<header class="site-header" id="siteHeader">
  <div class="container header-inner">
    <a href="<?= e(app_url('index.php')) ?>" class="brand" aria-label="VoltKart Home">
      <span class="brand-mark"><?= icon_svg('zap', 20) ?></span>
      <span class="brand-text">
        <strong>Volt<span>Kart</span></strong>
        <small>ECE &amp; EEE LAB STORE</small>
      </span>
    </a>

    <!-- Smart Live AJAX Search -->
    <form class="header-search" action="<?= e(app_url('products.php')) ?>" method="get" autocomplete="off" role="search">
      <span class="search-icon"><?= icon_svg('search', 17) ?></span>
      <input
        type="search"
        name="q"
        id="liveSearchInput"
        value="<?= e($_GET['q'] ?? '') ?>"
        placeholder="Search Arduino, ESP32, ultrasonic, multimeter…"
        aria-label="Search electronic components"
      >
      <div class="search-dropdown" id="liveSearchResults" hidden></div>
    </form>

    <nav class="header-actions" aria-label="Primary actions">
      <a href="<?= e(app_url('products.php')) ?>" class="nav-link <?= $currentPage === 'products.php' ? 'active' : '' ?>">Catalog</a>

      <?php if ($user): ?>
        <a href="<?= e(app_url('orders.php')) ?>" class="nav-link <?= $currentPage === 'orders.php' ? 'active' : '' ?>">Orders</a>
        <?php if ($user['role'] === 'delivery' || $user['role'] === 'admin'): ?>
          <a href="<?= e(app_url('delivery/index.php')) ?>" class="nav-link nav-portal <?= strpos($_SERVER['PHP_SELF'] ?? '', '/delivery/') !== false ? 'active' : '' ?>">
            <?= icon_svg('truck', 15) ?><span>Delivery</span>
          </a>
        <?php endif; ?>
        <?php if ($user['role'] === 'admin'): ?>
          <a href="<?= e(app_url('admin/index.php')) ?>" class="nav-link nav-portal <?= strpos($_SERVER['PHP_SELF'] ?? '', '/admin/') !== false ? 'active' : '' ?>">
            <?= icon_svg('shield', 15) ?><span>Admin</span>
          </a>
        <?php endif; ?>
      <?php endif; ?>

      <a href="<?= e(app_url('cart.php')) ?>" class="icon-btn cart-btn" aria-label="Shopping Cart">
        <?= icon_svg('cart', 19) ?>
        <span class="cart-badge" id="headerCartBadge" <?= $cartCount > 0 ? '' : 'hidden' ?>><?= $cartCount ?></span>
      </a>

      <?php if ($user): ?>
        <div class="user-menu">
          <button type="button" class="user-trigger" id="userMenuBtn" aria-expanded="false">
            <?php if (!empty($user['avatar_url'])): ?>
              <img src="<?= e($user['avatar_url']) ?>" alt="<?= e($user['name']) ?>" class="avatar-img" referrerpolicy="no-referrer">
            <?php else: ?>
              <span class="avatar-initials"><?= e(user_initials($user['name'])) ?></span>
            <?php endif; ?>
            <span class="user-name-short"><?= e(explode(' ', $user['name'])[0]) ?></span>
          </button>
          <div class="user-dropdown" id="userDropdown" hidden>
            <div class="user-dd-head">
              <strong><?= e($user['name']) ?></strong>
              <small><?= e($user['email']) ?></small>
              <span class="role-chip role-<?= e($user['role']) ?>"><?= e(ucfirst($user['role'])) ?></span>
            </div>
            <a href="<?= e(app_url('orders.php')) ?>"><?= icon_svg('package', 16) ?> My Orders &amp; OTP</a>
            <a href="<?= e(app_url('orders.php#returns')) ?>"><?= icon_svg('rotate', 16) ?> Returns Portal</a>
            <?php if ($user['role'] === 'delivery' || $user['role'] === 'admin'): ?>
              <a href="<?= e(app_url('delivery/index.php')) ?>"><?= icon_svg('truck', 16) ?> Delivery Portal</a>
            <?php endif; ?>
            <?php if ($user['role'] === 'admin'): ?>
              <a href="<?= e(app_url('admin/index.php')) ?>"><?= icon_svg('shield', 16) ?> Admin Dashboard</a>
            <?php endif; ?>
            <div class="dd-divider"></div>
            <a href="<?= e(app_url('logout.php')) ?>" class="dd-danger"><?= icon_svg('logout', 16) ?> Sign Out</a>
          </div>
        </div>
      <?php else: ?>
        <a href="<?= e(app_url('login.php')) ?>" class="btn btn-primary btn-sm">Sign In</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<main class="main-content">
