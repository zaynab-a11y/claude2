<?php
// Lorphic SEO Dashboard - Configuration

define('DB_HOST', 'localhost');
define('DB_NAME', 'lorphic_seo');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'Lorphic');
define('APP_URL', 'http://localhost/lorphic');
define('SESSION_NAME', 'lorphic_session');
define('SESSION_LIFETIME', 86400); // 24 hours

define('REPORTS_DIR', __DIR__ . '/../reports/');

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Timezone
date_default_timezone_set('UTC');
