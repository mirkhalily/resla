<?php
/**
 * اسکریپت پاک‌سازی — فقط از داخل ToolsController::cleanup اجرا می‌شود.
 * (require با ob_start — خروجی متنی در پیام Flash نمایش داده می‌شود)
 */

// ⛔ جلوگیری از اجرای مستقیم از مرورگر
if (isset($_SERVER['SCRIPT_FILENAME'])
    && realpath((string) $_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    die('دسترسی مستقیم مجاز نیست.');
}

// نکته: این فایل داخل namespace اجرا می‌شود → کلاس‌ها باید کاملاً نام‌گذاری شوند.
use App\Database;

$removedFiles = 0;
$removedAttempts = 0;

// ۱) حذف فایل‌های موقت ایمپورت قدیمی‌تر از ۲۴ ساعت
$tmpBase = dirname(__DIR__) . '/storage/tmp';
$expire  = time() - 86400;

foreach ([$tmpBase . '/import_files', $tmpBase] as $dir) {
    if (!is_dir($dir)) continue;
    foreach (glob($dir . '/import_*') ?: [] as $path) {
        if (!is_file($path)) continue;
        if (filemtime($path) < $expire) {
            if (@unlink($path)) $removedFiles++;
        }
    }
}

// ۲) حذف تلاش‌های ورود قدیمی‌تر از ۳۰ روز (سیاست حریم خصوصی)
try {
    $removedAttempts = Database::execute(
        "DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL '30 days'"
    );
} catch (\Throwable $e) {
    error_log('[Cleanup] login_attempts purge failed: ' . $e->getMessage());
}

// ۳) پاک‌سازی کش نمودارهای داشبورد
$removedCache = 0;
$cacheDir = dirname(__DIR__) . '/storage/cache';
if (is_dir($cacheDir)) {
    foreach (glob($cacheDir . '/*.json') ?: [] as $path) {
        if (is_file($path) && @unlink($path)) $removedCache++;
    }
}

echo 'فایل‌های موقت حذف‌شده: ' . $removedFiles
   . ' | تلاش‌های ورود پاک‌شده: ' . $removedAttempts
   . ' | کش‌ها پاک‌شده: ' . $removedCache;
