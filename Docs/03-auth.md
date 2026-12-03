# 🔐 احراز هویت و مجوزها

## فهرست
1. [جریان ورود](#جریان-ورود)
2. [نقش‌ها](#نقشها)
3. [مجوزها](#مجوزها)
4. [Middlewareها](#middlewareها)
5. [2FA](#2fa)
6. [CAPTCHA و Rate Limit](#captcha-و-rate-limit)

## جریان ورود

```
GET /login → نمایش فرم
POST /login
  ├─ Rate Limit (IP)
  ├─ چک CAPTCHA (اگر لازم)
  ├─ Auth::attempt(username, password, ip)
  │    ├─ یافتن کاربر
  │    ├─ چک قفل حساب
  │    ├─ password_verify()
  │    ├─ اگر 2FA: → /2fa/challenge
  │    └─ session_regenerate_id()
  ▼
/dashboard
```

### قفل حساب

- ۵ تلاش ناموفق → قفل ۳۰ دقیقه‌ای
- پیام یکسان برای «کاربر نیست» و «رمز غلط»
- ثبت در `login_attempts` + `audit_logs`

## نقش‌ها

| نقش | توضیح | دسترسی |
|---|---|---|
| `admin` | مدیر سیستم | همه |
| `hr` | کارگزینی | کارکنان، نامه‌ها، مصرف‌ها |
| `finance` | مالی | دسته‌های مالی، مصرف‌ها |
| `user` | کاربر عادی | فقط پروفایل |

## مجوزها

### لیست کامل

```php
'employees.view'      => 'مشاهده کارکنان',
'employees.edit'      => 'افزودن/ویرایش کارکنان',
'employees.import'    => 'ایمپورت اکسل کارکنان',
'restaurants.view'    => 'مشاهده رستوران‌ها',
'restaurants.manage'  => 'افزودن/ویرایش رستوران‌ها',
'restaurants.import'  => 'ایمپورت اکسل رستوران‌ها',
'letters.view'        => 'مشاهده نامه‌ها',
'letters.issue'       => 'صدور نامه',
'letters.edit'        => 'ویرایش نامه‌ها',
'letters.delete'      => 'حذف نامه‌ها',
'letters.print'       => 'چاپ نامه',
'consumptions.view'   => 'مشاهده استفاده‌ها',
'consumptions.edit'   => 'ثبت/ویرایش استفاده',
'consumptions.delete' => 'حذف استفاده',
'finance.view'        => 'مشاهده مالی',
'finance.create'      => 'ساخت دسته مالی',
'finance.edit'        => 'ویرایش دسته مالی',
'finance.delete'      => 'حذف/ابطال دسته مالی',
'finance.send'        => 'ارسال به مالی',
'reports.view'        => 'مشاهده گزارش‌ها',
'settings.edit'       => 'ویرایش تنظیمات',
'periods.manage'      => 'مدیریت دوره‌ها',
'users.view'          => 'مشاهده کاربران',
'users.manage'        => 'افزودن/ویرایش کاربران',
'audit.view'          => 'مشاهده رویدادنگاری',
'tools.manage'        => 'ابزارهای سیستم (بکاپ، پاک‌سازی)',
```

### مجوزهای پیش‌فرض هر نقش

```php
'admin'   => ['*'],
'hr'      => [
    'employees.view', 'employees.edit', 'employees.import',
    'restaurants.view',
    'letters.view', 'letters.issue', 'letters.print',
    'consumptions.view', 'consumptions.edit',
    'reports.view',
],
'finance' => [
    'finance.view', 'finance.create', 'finance.send',
    'consumptions.view', 'restaurants.view',
    'reports.view',
],
'user'    => [],
```

### مجوزهای ضمنی ⚡

هر مجوز عملیاتی، مجوز «مشاهده»ی همان بخش را نیز به‌طور خودکار به همراه دارد:

| اگر داشته باشید | به‌طور ضمنی دارید |
|---|---|
| `employees.edit` / `employees.import` | `employees.view` |
| `restaurants.manage` / `restaurants.import` | `restaurants.view` |
| `letters.issue` / `letters.edit` / `letters.delete` / `letters.print` | `letters.view` |
| `consumptions.edit` / `consumptions.delete` | `consumptions.view` |
| `finance.create` / `finance.edit` / `finance.delete` / `finance.send` | `finance.view` |
| `users.manage` | `users.view` |

این گسترش در `Auth::expandImplied()` انجام می‌شود و هم هنگام بررسی (`Auth::can`) و هم هنگام ذخیرهٔ فرم کاربر اعمال می‌شود.

### نحوه‌ی بررسی

```php
if (!Auth::can('letters.issue')) {
    http_response_code(403);
    view('errors.403');
    return;
}
```

```php
<?php if (Auth::can('letters.edit')): ?>
    <a href="...">ویرایش</a>
<?php endif; ?>
```

```php
$router->post('/hr/letters', [...], ['auth','can:letters.issue']);
```

## Middlewareها

| Middleware | کاری که می‌کند |
|---|---|
| `auth` | ورود اجباری |
| `guest` | فقط مهمان |
| `admin` | فقط admin |
| `hr` | admin یا hr |
| `finance` | admin یا finance |
| `can:permission.key` | مجوز خاص |

## 2FA

### TOTP بدون پکیج

`src/Totp.php` پیاده‌سازی RFC 6238:
- `generateSecret()` — secret ۳۲ کاراکتری
- `getCode($secret, $time)` — کد ۶ رقمی
- `verify($secret, $code)` — پنجره‌ی ±۱
- `getOtpauthUrl()` — برای QR

### جریان فعال‌سازی

```
/profile/2fa/setup → QR
  ▼
اسکن با Google Authenticator
  ▼
POST /profile/2fa/enable
  ▼
ذخیره secret + ۸ کد بازیابی
  ▼
/profile/2fa/recovery-codes (فقط یک‌بار)
  ▼
از این پس: password + کد ۶ رقمی
```

### کدهای بازیابی

- ۸ کد یک‌بارمصرف
- فرمت: XXXX-XXXX-XXXX
- ذخیره با password_hash()
- بعد از استفاده حذف می‌شوند

## CAPTCHA و Rate Limit

### CAPTCHA

- `src/Captcha.php` — GD آفلاین
- کد ۴ رقمی — فقط عدد (ارقام فارسی ورودی هم پذیرفته می‌شود)
- انقضا ۵ دقیقه
- نمایش شرطی: بعد از ۳ تلاش ناموفق

```php
private const CAPTCHA_AFTER_ATTEMPTS = 3;

private function needsCaptcha(): bool
{
    return ((int) ($_SESSION['_login_attempts'] ?? 0)) >= self::CAPTCHA_AFTER_ATTEMPTS;
}
```

### Rate Limit

| مسیر | محدودیت |
|---|---|
| `POST /login` | ۱۰ در دقیقه |
| `GET /hr/search/query` | ۳۰ در دقیقه |
| `POST /hr/letters` | ۵۰ در ساعت |

پیاده‌سازی: `src/RateLimiter.php` (Session-based)