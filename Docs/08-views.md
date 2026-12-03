# 🎨 Viewها

## ساختار

```
views/
├── layouts/
│   ├── app.php
│   ├── guest.php
│   └── partials/
│       ├── sidebar.php
│       ├── navbar.php
│       ├── flash.php
│       └── pagination.php
├── auth/
│   ├── login.php
│   ├── captcha.php
│   └── 2fa-challenge.php
├── admin/
│   ├── dashboard.php
│   ├── employees/
│   ├── restaurants/
│   ├── users/
│   ├── import.php
│   ├── import-map.php
│   ├── import-preview.php
│   ├── periods/
│   ├── settings.php
│   ├── audit.php
│   ├── tools.php           ← ابزارهای سیستم (آمار، بکاپ، لاگ، پاک‌سازی)
│   ├── log-viewer.php      ← نمایش فایل‌های لاگ
│   └── letters/
├── hr/
│   ├── search.php
│   ├── letters/
│   └── consumptions/
├── finance/
│   └── batches/
├── reports/
├── profile/
├── letters/
│   └── referral.php
├── help/
│   └── index.php         ◄ راهنمای تصویری استفاده (منوی راهنما)
└── errors/
    ├── 403.php
    ├── 404.php
    └── 500.php
```

## توابع کلیدی

| تابع | کاربرد |
|---|---|
| `e($value)` | Escape (XSS prevention) |
| `jdate($date, $format)` | تاریخ شمسی فارسی |
| `money($number)` | عدد با کاما فارسی |
| `fa_digits($value)` | 123 → ۱۲۳ |
| `fa_normalize($str)` | ي/ك → ی/ک |
| `digits_to_latin($str)` | ۱۲۳ → 123 |
| `csrf_field()` | `<input hidden name="_token">` |
| `render_flashes()` | نمایش پیام‌ها |
| `view('name', $data)` | رندر بدون layout |
| `view_layout('app', 'name', $data)` | رندر با layout |

## الگوی Layout

```php
// Controller
view_layout('app', 'admin.employees.index', [
    'result' => $result,
    'title'  => 'کارکنان',
]);

// View
<div class="card">
    <div class="card-header">...</div>
    <div class="card-body">...</div>
</div>

// Layout: <?= $content ?>
```

## Sidebar

منو بر اساس نقش:

```php
<?php if ($u && \App\Auth::can('employees.view')): ?>
    <a href="/admin/employees">کارکنان</a>
<?php endif; ?>
```

## Layout اصلی

- `.main-wrapper` (flex column, min-height: 100vh)
- `.main-content-inner` (flex: 1)
- `.app-footer` (چسبیده به پایین)

Footer:
```html
<footer class="app-footer">
    <div class="footer-line1">
        حوزه فناوری اطلاعات و ارتباطات دانشگاه آزاد اسلامی یزد
    </div>
    <div class="footer-line2">
        Copyright © 2026-2036 Information Technology of IAUYazd ...
    </div>
</footer>
```

## قالب چاپ نامه

- A5 (`@page { size: A5; }`)
- مستقل از Layout
- دکمه `window.print()`
- LTR برای اعداد: `class="ltr-num"`

## Datepicker

- `assets/js/persian-datepicker.js`
- کلاس `datepicker` روی input
- راه‌اندازی خودکار

## Bootstrap 5 RTL

- `assets/css/bootstrap.rtl.min.css`
- RTL کامل
- Icons: `bootstrap-icons.css`

## تم رابط کاربری (مینیمال حرفه‌ای)

تم سراسری در `assets/css/app.css` با متغیرهای CSS تعریف شده است:

| متغیر | مقدار | کاربرد |
|---|---|---|
| `--accent` | `#0e6e74` | رنگ تأکیدی (فیروزه‌ای تیره) |
| `--accent-soft` | `#e7f2f3` | پس‌زمینهٔ ملایم فیروزه‌ای |
| `--bg` / `--surface` | `#f5f6f8` / `#ffffff` | پس‌زمینهٔ صفحه / کارت‌ها |
| `--border` | `#e5e7eb` | حاشیهٔ مویی کارت‌ها |
| `--shadow-sm` | بسیار ملایم | سایهٔ کارت‌ها |

اجزای اصلی: `.sidebar` (سفید با نشانگر فعال)، `.stat-card` + `.stat-icon`، `.btn-soft`، `.badge-status-*`، `.progress-accent`، `.login-card`، `.app-footer`.