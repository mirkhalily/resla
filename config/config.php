<?php
/**
 * تنظیمات اصلی سامانه
 * ⚠️ این فایل حاوی اطلاعات حساس است — از نسخه‌گذاری خارج نگه دارید.
 */

return [
    // ---------- عمومی ----------
    'app_name'       => 'سامانه معرفی نامه دانشگاه',
    'app_version'    => '1.4.0',
    'app_url'  => ((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? "https" : "http") 
                  . "://" . ($_SERVER['HTTP_HOST'] ?? 'localhost'),    'timezone'       => 'Asia/Tehran',
    'locale'         => 'fa',

    // نمایش جزئیات خطا به کاربر — در محیط عملیاتی همیشه false نگه دارید.
    // (جزئیات خطاها همیشه در storage/logs/app.log ثبت می‌شود)
    'app_debug'      => false,

    // ---------- امنیت ----------
    'session_name'           => 'referral_session',
    'session_lifetime'       => 1800,        // ۳۰ دقیقه
    'session_secure'         => true,        // فقط HTTPS
    'session_httponly'       => true,
    'session_samesite'       => 'Lax',

    'max_login_attempts'     => 5,
    'login_lock_minutes'     => 30,
    'max_login_attempts_ip'  => 20,
    'rate_search_per_minute' => 30,
    'rate_letter_per_hour'   => 50,

    'password_min_length'    => 10,
    'captcha_length'         => 5,
    'captcha_expire_seconds' => 300,

    // ---------- کسب‌وکار (defaults قابل تغییر در DB) ----------
    'default_period_days'              => 180,
    'default_amount_per_person'        => 0,
    'default_university_name'          => 'دانشگاه',

    // ---------- مسیرها ----------
    'storage_path'  => __DIR__ . '/../storage',
    'uploads_path'  => __DIR__ . '/../uploads',
    'logs_path'     => __DIR__ . '/../storage/logs',
    'fonts_path'    => __DIR__ . '/../assets/fonts',
];