<?php

use App\Csrf;
use App\Flash;
use App\JalaliDate;

/** تنظیم از config */
function cfg(string $key, mixed $default = null): mixed
{
    static $cache = null;
    if ($cache === null) $cache = $GLOBALS['config'] ?? [];
    return $cache[$key] ?? $default;
}

/** Escape خروجی (ضد XSS) */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** ریدایرکت */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** بازگشت به صفحه‌ی قبل */
function back(): void
{
    redirect($_SERVER['HTTP_REFERER'] ?? '/');
}

/** رندر View */
function view(string $name, array $data = [], ?string $layout = null): void
{
    $file = __DIR__ . '/../views/' . str_replace('.', '/', $name) . '.php';
    if (!file_exists($file)) {
        http_response_code(500);
        die("View not found: {$name}");
    }
    extract($data, EXTR_SKIP);
    require $file;
}

/** رندر View با Layout */
function view_layout(string $layout, string $name, array $data = []): void
{
    $content_file = __DIR__ . '/../views/' . str_replace('.', '/', $name) . '.php';
    if (!file_exists($content_file)) {
        http_response_code(500);
        die("View not found: {$name}");
    }
    extract($data, EXTR_SKIP);
    ob_start();
    require $content_file;
    $content = ob_get_clean();

    $layout_file = __DIR__ . '/../views/layouts/' . $layout . '.php';
    require $layout_file;
}

/** خروجی JSON */
function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** CSRF token */
function csrf_token(): string { return Csrf::token(); }
function csrf_field(): string { return Csrf::field(); }

/** URL تصویر CAPTCHA */
function captcha_src(): string { return '/captcha'; }

/**
 * تبدیل ارقام لاتین به فارسی
 */
function fa_digits(mixed $value): string
{
    return strtr((string) $value, [
        '0'=>'۰','1'=>'۱','2'=>'۲','3'=>'۳','4'=>'۴',
        '5'=>'۵','6'=>'۶','7'=>'۷','8'=>'۸','9'=>'۹',
    ]);
}

/**
 * نرمال‌سازی کاراکترهای عربی به فارسی
 * ي → ی، ك → ک، ة → ه و ...
 */
function fa_normalize(?string $str): string
{
    if ($str === null || $str === '') return '';
    $map = [
        'ي' => 'ی',
        'ك' => 'ک',
        'ة' => 'ه',
        'ۀ' => 'ه',
        'أ' => 'ا',
        'إ' => 'ا',
        'ؤ' => 'و',
        'ئ' => 'ی',
        "\u{064B}" => '', "\u{064C}" => '', "\u{064D}" => '',
        "\u{064E}" => '', "\u{064F}" => '', "\u{0650}" => '',
        "\u{0651}" => '', "\u{0652}" => '',
    ];
    return strtr($str, $map);
}

/** فرمت تاریخ شمسی — با ارقام فارسی */
function jdate($datetime, string $format = 'Y/m/d'): string
{
    return fa_digits(JalaliDate::format($datetime, $format));
}

/** فرمت عدد — با ارقام فارسی */
function money(int|float|null $n): string
{
    return fa_digits(number_format((float) $n));
}

/** بررسی درخواست AJAX */
function is_ajax(): bool
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

/** input امن از POST */
function post(string $key, mixed $default = null): mixed
{
    return $_POST[$key] ?? $default;
}

/** input امن از GET */
function get(string $key, mixed $default = null): mixed
{
    return $_GET[$key] ?? $default;
}

/** نمایش پیام‌های Flash */
function render_flashes(): void
{
    foreach (Flash::get() as $f) {
        $type = e($f['type']);
        $msg  = e($f['message']);
        echo "<div class=\"alert alert-{$type} alert-dismissible fade show\">
                {$msg}
                <button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"alert\"></button>
              </div>";
    }
}

function arr_get(array $arr, string $key, mixed $default = null): mixed
{
    return $arr[$key] ?? $default;
}

function safe_unlink(string $path): bool
{
    if (is_file($path) && str_contains($path, 'storage')) {
        return @unlink($path);
    }
    return false;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/** خواندن مقدار قدیمی فرم */
function old(string $key, mixed $default = null): mixed
{
    return $_SESSION['_old'][$key] ?? $default;
}

/** ساخت لینک صفحه‌بندی */
function page_url(int $page): string
{
    $query = $_GET;
    $query['page'] = $page;
    return '?' . http_build_query($query);
}
/**
 * تبدیل ارقام فارسی/عربی به لاتین
 * برای ورودی‌ها — قبل از اعتبارسنجی و ذخیره
 */
function digits_to_latin(?string $value): string
{
    if ($value === null) return '';
    return strtr($value, [
        '۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4',
        '۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9',
        '٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4',
        '٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9',
    ]);
}

/**
 * نرمال‌سازی کل آرایه‌ی ورودی
 * - ارقام فارسی/عربی → لاتین
 * - حروف عربی → فارسی
 */
function normalize_input(array $data, array $except = []): array
{
    foreach ($data as $k => $v) {
        if (in_array($k, $except, true)) continue;
        if (is_string($v) && $v !== '') {
            $data[$k] = digits_to_latin(fa_normalize($v));
        }
    }
    return $data;
}
/**
 * ستون قابل مرتب‌سازی برای جدول
 * کلیک → چرخش sort/dir و حفظ فیلترهای فعلی
 *
 * @param string $column      نام ستون DB (باید در $allowedOrder مدل باشد)
 * @param string $label       برچسب نمایش
 * @param string $defaultSort ستون پیش‌فرض sort
 */
function sort_header(string $column, string $label, string $defaultSort = 'created_at'): string
{
    $currentSort = (string) ($_GET['sort'] ?? $defaultSort);
    $currentDir  = strtolower((string) ($_GET['dir'] ?? 'desc'));
    $currentDir  = $currentDir === 'asc' ? 'asc' : 'desc';

    $newDir = ($currentSort === $column && $currentDir === 'asc') ? 'desc' : 'asc';

    $query = $_GET;
    $query['sort'] = $column;
    $query['dir']  = $newDir;
    $query['page'] = 1;

    $url = '?' . http_build_query($query);

    if ($currentSort === $column) {
        $icon = ' <i class="bi bi-caret-' . ($currentDir === 'asc' ? 'up' : 'down') . '-fill small text-primary"></i>';
        $cls  = 'text-dark fw-bold';
    } else {
        $icon = ' <i class="bi bi-arrow-down-up small text-muted opacity-50"></i>';
        $cls  = 'text-dark';
    }

    return '<a href="' . e($url) . '" class="text-decoration-none ' . $cls . ' d-inline-flex align-items-center gap-1">'
         . e($label) . $icon . '</a>';
}