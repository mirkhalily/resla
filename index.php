<?php
/**
 * Front Controller — نسخه‌ی مقاوم
 * مسیر: public/index.php یا /var/www/html/index.php
 */

declare(strict_types=1);

// ═══════════════════════════════════════════════════════
// ۱) خطاها — فقط در لاگ؛ جزئیات با app_debug=true در config
// ═══════════════════════════════════════════════════════
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('Asia/Tehran');

// ═══════════════════════════════════════════════════════
// ۲) نمایش خطا (مستقل از ini) — جزئیات فقط در حالت debug
// ═══════════════════════════════════════════════════════
$showError = function (string $title, string $message, ?string $file = null, ?int $line = null, ?string $trace = null) {
    // همیشه جزئیات در لاگ ثبت می‌شود
    error_log("[$title] $message" . ($file ? " ($file:$line)" : ''));

    // نمایش جزئیات به کاربر فقط در حالت debug
    $debug = function_exists('cfg') ? (bool) cfg('app_debug', false) : false;
    if (!$debug) {
        $message = 'خطای داخلی سرور رخ داد. جزئیات در فایل لاگ ثبت شد.';
        $file = null;
        $line = null;
        $trace = null;
    }

    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!DOCTYPE html><html lang="fa" dir="rtl"><head><meta charset="UTF-8">'
       . '<title>خطا</title><style>'
       . 'body{font-family:monospace;padding:20px;background:#1e293b;color:#eee;line-height:1.6;}'
       . 'pre{background:#0f172a;padding:15px;border-radius:6px;overflow:auto;white-space:pre-wrap;font-size:13px;}'
       . 'h2{color:#ef4444;} code{color:#fbbf24;} .box{background:#334155;padding:15px;border-radius:6px;margin-bottom:15px;}'
       . '</style></head><body>'
       . '<h2>❌ ' . htmlspecialchars($title) . '</h2>'
       . '<div class="box"><p>' . htmlspecialchars($message) . '</p>'
       . ($file ? '<p><code>' . htmlspecialchars($file) . ':' . (int) $line . '</code></p>' : '')
       . '</div>'
       . ($trace ? '<details><summary>📋 Stack Trace</summary><pre>' . htmlspecialchars($trace) . '</pre></details>' : '')
       . '</body></html>';
};

register_shutdown_function(function () use ($showError) {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        $showError('خطای Fatal', $e['message'], $e['file'], $e['line']);
    }
});

// ═══════════════════════════════════════════════════════
// ۳) پیدا کردن bootstrap
// ═══════════════════════════════════════════════════════
$bootstrapFile = null;
foreach ([
    __DIR__ . '/src/bootstrap.php',
    __DIR__ . '/../src/bootstrap.php',
] as $path) {
    if (is_file($path)) { $bootstrapFile = $path; break; }
}

if (!$bootstrapFile) {
    $showError('bootstrap.php پیدا نشد', 'مسیرهای بررسی‌شده وجود ندارند.');
    exit;
}

// ═══════════════════════════════════════════════════════
// ۴) راه‌اندازی
// ═══════════════════════════════════════════════════════
try {
    require $bootstrapFile;
} catch (Throwable $e) {
    $showError('خطا در bootstrap', $e->getMessage(), $e->getFile(), $e->getLine(), $e->getTraceAsString());
    exit;
}

// ═══════════════════════════════════════════════════════
// ۵) اجرای مسیرها
// ═══════════════════════════════════════════════════════
try {
    if (!class_exists('Router')) {
        throw new RuntimeException('کلاس Router یافت نشد. src/bootstrap.php را چک کنید.');
    }

    $router = new Router();

    $routesFile = null;
    foreach ([
        dirname($bootstrapFile) . '/../routes/web.php',
        __DIR__ . '/routes/web.php',
    ] as $path) {
        if (is_file($path)) { $routesFile = $path; break; }
    }

    if (!$routesFile) {
        throw new RuntimeException('routes/web.php پیدا نشد.');
    }
    require $routesFile;

    $router->dispatch($_SERVER['REQUEST_URI'] ?? '/', $_SERVER['REQUEST_METHOD'] ?? 'GET');

} catch (Throwable $e) {
    $showError('خطا در اجرا', $e->getMessage(), $e->getFile(), $e->getLine(), $e->getTraceAsString());
}