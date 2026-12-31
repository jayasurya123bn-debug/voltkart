<?php
/**
 * VoltKart - Secure PDO MySQL Connection
 * Compatible with ProFreeHost PHP 8+ / MariaDB / MySQL
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function get_db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        // Sync session time zone softly (ignore if restricted on shared host)
        try {
            $pdo->exec("SET time_zone = '+05:30'");
        } catch (Throwable $ignore) {}
    } catch (PDOException $e) {
        error_log('[VoltKart DB Error] ' . $e->getMessage());
        http_response_code(503);
        $isApi = str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/');
        if ($isApi) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok' => false,
                'error' => 'Database connection unavailable. Please check config/config.php credentials.'
            ]);
        } else {
            echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Database Setup Required · VoltKart</title><style>body{margin:0;background:#070d19;color:#e2e8f0;font-family:system-ui,-apple-system,sans-serif;display:grid;place-items:center;min-height:100vh;padding:24px}.box{max-width:560px;background:#101a2f;border:1px solid rgba(56,189,248,.25);border-radius:18px;padding:32px;box-shadow:0 24px 60px rgba(0,0,0,.45)}h1{margin:0 0 12px;font-size:22px;color:#38bdf8}p,li{line-height:1.65;color:#cbd5e1;font-size:14px}code{background:#070d19;color:#7dd3fc;padding:2px 6px;border-radius:5px;font-size:13px}</style></head><body><div class="box"><h1>Database Connection Pending</h1><p>VoltKart could not connect to your MySQL database yet. Complete these 3 quick steps:</p><ol><li>Create a MySQL database in your <strong>ProFreeHost Control Panel</strong> (vPanel).</li><li>Open <strong>phpMyAdmin</strong> and import <code>database.sql</code>.</li><li>Update <code>DB_HOST</code>, <code>DB_NAME</code>, <code>DB_USER</code>, and <code>DB_PASS</code> inside <code>config/config.php</code>.</li></ol><p style="color:#64748b;font-size:12px;margin-top:20px">Detailed walkthrough available in <code>DEPLOYMENT_PROFREEHOST.md</code>.</p></div></body></html>';
        }
        exit;
    }

    return $pdo;
}
