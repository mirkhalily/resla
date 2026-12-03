<?php
/**
 * راه‌اندازی سامانه
 * مسیر: src/bootstrap.php
 */

declare(strict_types=1);

// ═══════════════════════════════════════════════════════
// نسخهٔ سامانه — تنها مرجع نمایش نسخه (فوتر و لینک فایل‌ها)
// ═══════════════════════════════════════════════════════
define('APP_VERSION', '1.5.0');
// ═══════════════════════════════════════════════════════
// بارگذاری Composer autoload (اگر vendor نصب شده باشد)
// ═══════════════════════════════════════════════════════
$vendorAutoload = __DIR__ . '/../vendor/autoload.php';
if (is_file($vendorAutoload)) {
    require $vendorAutoload;
}

// ═══════════════════════════════════════════════════════
// ۱) Autoloader برای کلاس‌های namespace App\
// ═══════════════════════════════════════════════════════
spl_autoload_register(function (string $class) {
    $prefix = 'App\\';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) return;

    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($file)) {
        require $file;
    }
});

// ═══════════════════════════════════════════════════════
// ۲) helpers (توابع کمکی)
// ═══════════════════════════════════════════════════════
require __DIR__ . '/helpers.php';

// ═══════════════════════════════════════════════════════
// ۳) کلاس‌هایی که namespace ندارند (باید صریح require شوند)
// ═══════════════════════════════════════════════════════
require __DIR__ . '/Router.php';

// ═══════════════════════════════════════════════════════
// ۴) تنظیمات
// ═══════════════════════════════════════════════════════
$config   = require __DIR__ . '/../config/config.php';
$dbConfig = require __DIR__ . '/../config/database.php';

// ═══════════════════════════════════════════════════════
// ۵) Session
// ═══════════════════════════════════════════════════════
ini_set('session.gc_maxlifetime', (string) $config['session_lifetime']);
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_samesite', $config['session_samesite']);

session_name($config['session_name']);
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => $config['session_secure'],
    'httponly' => $config['session_httponly'],
    'samesite' => $config['session_samesite'],
]);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// چرخش session ID هر ۳۰ دقیقه
if (!isset($_SESSION['_last_regen'])) {
    $_SESSION['_last_regen'] = time();
} elseif (time() - $_SESSION['_last_regen'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['_last_regen'] = time();
}

// ═══════════════════════════════════════════════════════
// ۶) اتصال دیتابیس — با namespace کامل
// ═══════════════════════════════════════════════════════
\App\Database::init($dbConfig);

// ═══════════════════════════════════════════════════════
// ۷) در دسترس قرار دادن config
// ═══════════════════════════════════════════════════════
$GLOBALS['config'] = $config;