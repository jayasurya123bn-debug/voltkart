<?php
/**
 * VoltKart - Firebase Google Sign-In Session Handler
 * ProFreeHost compatible (zero outbound cURL required when VERIFY_FIREBASE_TOKEN = false).
 * Also supports safe Demo Quick Sign-In when DEMO_MODE is active (placeholder Firebase keys).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

require_csrf_json();
$input = get_json_input();
$mode = (string)($input['mode'] ?? 'firebase');
$guestCart = is_array($input['guest_cart'] ?? null) ? $input['guest_cart'] : [];

$pdo = get_db();

if ($mode === 'demo') {
    if (!DEMO_MODE) {
        json_response(['ok' => false, 'error' => 'Demo sign-in is disabled. Please use Google Sign-In.'], 403);
    }
    $demoRole = (string)($input['role'] ?? 'customer');
    if (!in_array($demoRole, ['customer', 'admin', 'delivery'], true)) {
        $demoRole = 'customer';
    }
    $stmt = $pdo->prepare('SELECT id, google_uid, name, email, avatar_url, phone, role, default_address, city, state, pincode FROM users WHERE role = ? ORDER BY id ASC LIMIT 1');
    $stmt->execute([$demoRole]);
    $user = $stmt->fetch();

    if (!$user) {
        $uid = 'demo_' . $demoRole . '_' . bin2hex(random_bytes(4));
        $name = match ($demoRole) {
            'admin'    => 'VoltKart Admin',
            'delivery' => 'Karthik Sundaram',
            default    => 'Priya Krishnan',
        };
        $email = match ($demoRole) {
            'admin'    => 'admin@voltkart.edu',
            'delivery' => 'karthik.delivery@voltkart.edu',
            default    => 'priya.ece@voltkart.edu',
        };
        $ins = $pdo->prepare('INSERT INTO users (google_uid, name, email, role) VALUES (?, ?, ?, ?)');
        $ins->execute([$uid, $name, $email, $demoRole]);
        $user = [
            'id' => (int)$pdo->lastInsertId(),
            'google_uid' => $uid,
            'name' => $name,
            'email' => $email,
            'avatar_url' => null,
            'phone' => null,
            'role' => $demoRole,
            'default_address' => null,
            'city' => null,
            'state' => null,
            'pincode' => null,
        ];
    }
} else {
    // Firebase Google Sign-In Sync
    $uid = trim((string)($input['uid'] ?? ''));
    $email = strtolower(trim((string)($input['email'] ?? '')));
    $name = trim((string)($input['name'] ?? ''));
    $avatar = trim((string)($input['photoURL'] ?? ''));
    $idToken = trim((string)($input['idToken'] ?? ''));

    if ($uid === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_response(['ok' => false, 'error' => 'Valid Google account details are required.'], 422);
    }

    if ($name === '') {
        $name = ucfirst(explode('@', $email)[0]);
    }
    if ($avatar !== '' && !preg_match('#^https://#i', $avatar)) {
        $avatar = '';
    }

    // Validate Firebase JWT structure and claims (prevents raw uid/email spoofing)
    $jwtParts = explode('.', $idToken);
    if (count($jwtParts) !== 3) {
        json_response(['ok' => false, 'error' => 'Missing or invalid Google sign-in token.'], 401);
    }
    $payloadJson = base64_decode(strtr($jwtParts[1], '-_', '+/'), true);
    $claims = is_string($payloadJson) ? json_decode($payloadJson, true) : null;
    $expectedIss = 'https://securetoken.google.com/' . FIREBASE_PROJECT_ID;
    if (
        !is_array($claims)
        || ($claims['aud'] ?? '') !== FIREBASE_PROJECT_ID
        || ($claims['iss'] ?? '') !== $expectedIss
        || (int)($claims['exp'] ?? 0) <= time()
        || (string)($claims['sub'] ?? '') !== $uid
        || strtolower((string)($claims['email'] ?? '')) !== $email
    ) {
        json_response(['ok' => false, 'error' => 'Google sign-in token claims mismatch or expired.'], 401);
    }

    // Optional server-side token verification for hosts permitting outbound HTTPS cURL
    if (VERIFY_FIREBASE_TOKEN && function_exists('curl_init')) {
        $ch = curl_init('https://identitytoolkit.googleapis.com/v1/accounts:lookup?key=' . urlencode(FIREBASE_API_KEY));
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode(['idToken' => $idToken]),
        ]);
        $resp = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($httpCode !== 200 || !$resp) {
            json_response(['ok' => false, 'error' => 'Firebase token verification failed.'], 401);
        }
        $verified = json_decode($resp, true);
        $fbUser = $verified['users'][0] ?? null;
        if (!$fbUser || strtolower((string)($fbUser['email'] ?? '')) !== $email) {
            json_response(['ok' => false, 'error' => 'Google account token mismatch.'], 401);
        }
        $uid = (string)($fbUser['localId'] ?? $uid);
    }

    // Upsert user into MySQL (never overwrite admin/delivery role!)
    $stmt = $pdo->prepare('SELECT id, google_uid, name, email, avatar_url, phone, role, default_address, city, state, pincode FROM users WHERE google_uid = ? OR email = ? LIMIT 1');
    $stmt->execute([$uid, $email]);
    $existing = $stmt->fetch();

    if ($existing) {
        $upd = $pdo->prepare('UPDATE users SET google_uid = ?, name = ?, avatar_url = COALESCE(NULLIF(?, ""), avatar_url) WHERE id = ?');
        $upd->execute([$uid, mb_substr($name, 0, 120), mb_substr($avatar, 0, 500), (int)$existing['id']]);
        $existing['google_uid'] = $uid;
        $existing['name'] = mb_substr($name, 0, 120);
        if ($avatar !== '') {
            $existing['avatar_url'] = mb_substr($avatar, 0, 500);
        }
        $user = $existing;
    } else {
        $ins = $pdo->prepare('INSERT INTO users (google_uid, name, email, avatar_url, role) VALUES (?, ?, ?, ?, "customer")');
        $ins->execute([
            mb_substr($uid, 0, 128),
            mb_substr($name, 0, 120),
            mb_substr($email, 0, 160),
            $avatar !== '' ? mb_substr($avatar, 0, 500) : null,
        ]);
        $newId = (int)$pdo->lastInsertId();
        $user = [
            'id' => $newId,
            'google_uid' => $uid,
            'name' => $name,
            'email' => $email,
            'avatar_url' => $avatar !== '' ? $avatar : null,
            'phone' => null,
            'role' => 'customer',
            'default_address' => null,
            'city' => null,
            'state' => null,
            'pincode' => null,
        ];
    }
}

// Prevent session fixation
session_regenerate_id(true);
$_SESSION['user'] = $user;

// Merge any guest cart items into MySQL cart
if ($guestCart) {
    $upsertCart = $pdo->prepare(
        'INSERT INTO cart_items (user_id, product_id, quantity)
         SELECT ?, id, LEAST(?, GREATEST(stock, 1))
         FROM products WHERE id = ? AND is_active = 1 AND stock > 0
         ON DUPLICATE KEY UPDATE quantity = LEAST(50, quantity + VALUES(quantity))'
    );
    foreach (array_slice($guestCart, 0, 30) as $gc) {
        $pid = (int)($gc['product_id'] ?? 0);
        $qty = max(1, min(20, (int)($gc['quantity'] ?? 1)));
        if ($pid > 0) {
            try {
                $upsertCart->execute([(int)$user['id'], $qty, $pid]);
            } catch (Throwable $ignore) {}
        }
    }
}

$redirect = match ($user['role']) {
    'admin'    => app_url('admin/index.php'),
    'delivery' => app_url('delivery/index.php'),
    default    => app_url('index.php'),
};

json_response([
    'ok' => true,
    'user' => [
        'id' => (int)$user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'role' => $user['role'],
    ],
    'redirect' => $redirect,
]);
