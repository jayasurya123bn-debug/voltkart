<?php
/**
 * VoltKart - Application Configuration
 * Update these values before uploading to ProFreeHost htdocs/
 */

declare(strict_types=1);

// ----------------------------------------------------------------------------
// 1. Environment & Error Reporting
// ----------------------------------------------------------------------------
define('APP_NAME', 'VoltKart');
define('APP_TAGLINE', 'ECE & EEE Lab Store');
define('APP_CURRENCY', '₹');
define('FREE_SHIPPING_THRESHOLD', 499.00);
define('STANDARD_SHIPPING_FEE', 49.00);
define('GST_RATE', 0.18); // 18% GST shown transparently at checkout
define('STUDENT_COUPON_CODE', 'ECE10');
define('STUDENT_COUPON_DISCOUNT', 0.10); // 10% off

// Set to false on live production hosting once configured
define('APP_DEBUG', false);

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

date_default_timezone_set('Asia/Kolkata');

// ----------------------------------------------------------------------------
// 2. MySQL Database Credentials (From ProFreeHost Control Panel -> MySQL)
// ----------------------------------------------------------------------------
define('DB_HOST', getenv('VK_DB_HOST') ?: 'sql123.epizy.com');   // e.g. sqlXXX.epizy.com or sqlXXX.ezyro.com
define('DB_NAME', getenv('VK_DB_NAME') ?: 'epiz_00000000_voltkart');
define('DB_USER', getenv('VK_DB_USER') ?: 'epiz_00000000');
define('DB_PASS', getenv('VK_DB_PASS') ?: 'YOUR_MYSQL_PASSWORD');
define('DB_CHARSET', 'utf8mb4');

// ----------------------------------------------------------------------------
// 3. Firebase Authentication (Google Sign-In Provider)
// Paste your Firebase Web App config from Firebase Console -> Project Settings
// Note: ProFreeHost blocks outbound cURL on free tier, so Firebase JS SDK
//       handles Google OAuth client-side and syncs verified profile via session.
// ----------------------------------------------------------------------------
define('FIREBASE_API_KEY', getenv('VK_FB_API_KEY') ?: 'YOUR_FIREBASE_API_KEY');
define('FIREBASE_AUTH_DOMAIN', getenv('VK_FB_AUTH_DOMAIN') ?: 'YOUR_PROJECT.firebaseapp.com');
define('FIREBASE_PROJECT_ID', getenv('VK_FB_PROJECT_ID') ?: 'YOUR_PROJECT_ID');
define('FIREBASE_APP_ID', getenv('VK_FB_APP_ID') ?: 'YOUR_FIREBASE_APP_ID');

// Demo / College Viva Quick Login Mode:
// Automatically enabled ONLY while Firebase API key is still a placeholder.
// Set to false before going fully public in production!
define('DEMO_MODE', (FIREBASE_API_KEY === 'YOUR_FIREBASE_API_KEY' || FIREBASE_API_KEY === ''));

// Optional: set to true only on hosts that allow outbound HTTPS cURL
// (Verifies Firebase ID token against Google's tokeninfo endpoint server-side).
define('VERIFY_FIREBASE_TOKEN', false);

// ----------------------------------------------------------------------------
// 4. Base URL Helper (Works at root domain OR inside a subfolder like /voltkart)
// ----------------------------------------------------------------------------
if (!defined('BASE_URL')) {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dir = dirname($scriptName);
    // Walk up if inside /admin, /delivery, or /api
    if (preg_match('#/(admin|delivery|api)$#', $dir)) {
        $dir = dirname($dir);
    }
    $dir = rtrim($dir, '/');
    define('BASE_URL', $dir === '' || $dir === '.' ? '' : $dir);
}

function app_url(string $path = ''): string {
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return BASE_URL === '' ? '/' : BASE_URL . '/';
    }
    return (BASE_URL === '' ? '' : BASE_URL) . '/' . $clean;
}

function asset_url(string $path): string {
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    return app_url($path);
}

// ----------------------------------------------------------------------------
// 5. Hardened Session Bootstrap
// ----------------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);

    session_set_cookie_params([
        'lifetime' => 60 * 60 * 24 * 7, // 7 days
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('VOLTKART_SID');
    session_start();
}
