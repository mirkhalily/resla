# رِسلا (Resla) — سامانهٔ معرفی‌نامهٔ دانشگاه

> سامانهٔ مدیریت **معرفی‌نامه‌های رستوران کارکنان** — از صدور و چاپ نامه تا ثبت مصرف، دسته‌بندی مالی و گزارش‌گیری.
>
> توسعه‌یافته برای **حوزهٔ فناوری اطلاعات و ارتباطات دانشگاه آزاد اسلامی یزد** — PHP خالص، بدون فریم‌ورک، آمادهٔ استقرار روی هاست اشتراکی.

**📖 [راهنمای کامل کار با نرم‌افزار](Docs/15-user-guide.md)** · **📚 [مستندات فنی](Docs/README.md)** · **🚀 [راهنمای استقرار](Docs/DEPLOY.md)**

[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-17-4169E1?logo=postgresql&logoColor=white)](https://www.postgresql.org/)
[![Bootstrap](https://img.shields.io/badge/Bootstrap%205%20RTL-7952B3?logo=bootstrap&logoColor=white)](https://getbootstrap.com/)
[![Release](https://img.shields.io/badge/نسخهٔ فعلی-v1.6.0-green)](../../releases)

---

## 📌 معرفی

«رِسلا» چرخهٔ کامل معرفی‌نامه‌های غذایی کارکنان را مدیریت می‌کند:

```
کارمند ──► صدور معرفی‌نامه ──► چاپ (A5) ──► مصرف در رستوران ──► دستهٔ مالی ──► ارسال به مالی
```

- **بدون فریم‌ورک و بدون نیاز به Composer** برای هسته — مناسب هاست اشتراکی cPanel
- **فارسی/RTL** با تقویم شمسی، اعداد فارسی و فونت وزیرمتن
- **امن**: RBAC، 2FA (TOTP)، CAPTCHA، Rate Limit، Audit Log، محافظت SQLi/XSS/CSRF

## ✨ امکانات

| بخش | قابلیت‌ها |
|---|---|
| **کارکنان** | ثبت/ویرایش، کد ملی با چک‌سام، سابقه، ایمپورت CSV/XLSX با نگاشت خودکار هدر و پیش‌نمایش سه‌مرحله‌ای |
| **معرفی‌نامه** | صدور با شمارهٔ سریال اتمیک، قفل دوره (هر کارمند در هر دوره یک نامه)، Snapshot نرخ، چاپ A5 قابل تنظیم (سربرگ، متن، امضا، اعتبار)، ابطال با دلیل، چاپ مجدد با تاریخچه |
| **مصرف** | ثبت مصرف هر نامه (یک‌بار)، تأیید/رد، جستجوی نامه‌های استفاده‌نشده |
| **مالی** | دسته‌بندی مصرف‌ها در بازهٔ تاریخی با قفل `SKIP LOCKED`، شمارهٔ دسته (FIN-1404-0007)، خروجی CSV، ارسال قطعی به مالی، جلوگیری از ارسال مجدد با قید UNIQUE |
| **دوره‌ها** | دوره‌های زمانی با نرخ هر نفر، جلوگیری از تداخل دوره‌های فعال |
| **گزارش‌ها** | نامه‌ها، مصرف‌ها، در انتظار مالی، دسته‌ها، نامه‌های بدون مصرف + خروجی CSV و نمودار (Chart.js) |
| **کاربران** | ۴ نقش (admin / hr / finance / user) + مجوزهای ریزدانه، قفل حساب، بازگشایی |
| **امنیت** | 2FA TOTP بدون پکیج، CAPTCHA آفلاین (GD)، Rate Limit، رویدادنگاری (Audit Log) با before/after |
| **تنظیمات** | قالب نامه با متغیرها، لوگو، مهر/امضا، اعتبار نامه، پیش‌نمایش زندهٔ چاپ |
| **ابزارها** | بکاپ دیتابیس، مشاهدهٔ لاگ، پاک‌سازی |

## 🧱 استک فنی

| لایه | تکنولوژی |
|---|---|
| زبان | PHP 8.2+ (Pure PHP — بدون Framework) |
| دیتابیس | PostgreSQL (آزموده‌شده روی ۱۷) |
| معماری | Front Controller → Router → Controller → Service → Model (PDO) |
| فرانت‌اند | Bootstrap 5 RTL + jQuery + Bootstrap Icons |
| نمودار | Chart.js 4 |
| تاریخ شمسی | `JalaliDate` اختصاصی (بدون پکیج) |
| XLSX | PhpSpreadsheet (فقط در `vendor/` — برای ایمپورت) |
| چاپ نامه | قالب A5 + چاپ مرورگر (بدون وابستگی PDF) |

## 🗂️ ساختار پوشه‌ها

```
resla/
├── index.php            # Front Controller
├── .htaccess            # مسیریابی + هدرهای امنیتی + مسدودسازی مسیرهای حساس
├── config/              # config.php و database.php
├── src/                 # هستهٔ برنامه
│   ├── Models/          # لایهٔ داده (کوئری‌ها)
│   ├── Services/        # منطق کسب‌وکار (تراکنش‌ها)
│   └── Controllers/     # Admin / HR / Finance / Report
├── routes/web.php       # نقشهٔ کامل مسیرها
├── views/               # قالب‌های PHP (layouts, admin, hr, finance, ...)
├── assets/              # CSS / JS / فونت وزیرمتن (کاملاً محلی)
├── database/            # schema.sql ، seed.sql و migrationها
├── uploads/             # لوگو و فایل‌های آپلودی
├── storage/             # لاگ‌ها و فایل‌های موقت
└── Docs/                # مستندات کامل (از معماری تا استقرار)
```

## 🚀 نصب سریع

راهنمای کامل و گام‌به‌گام: [`Docs/DEPLOY.md`](Docs/DEPLOY.md) (مخصوص هاست اشتراکی cPanel)

```bash
# ۱) ایجاد دیتابیس و کاربر در PostgreSQL
# ۲) تنظیم اتصال در config/database.php
# ۳) اجرای اسکیما و دادهٔ اولیه
psql -U <user> -d <db> -f database/schema.sql
psql -U <user> -d <db> -f database/seed.sql

# ۴) اجرای migrationها (به ترتیب فهرست Docs/02-database.md)

# ۵) تغییر رمز ادمین پیش‌فرض (seed.sql) و حذف فایل‌های نصب
# ۶) فعال‌سازی HTTPS و بررسی چک‌لیست امنیتی Docs/DEPLOY.md
```

**پیش‌نیازها:** PHP 8.2+ با افزونه‌های `pdo_pgsql`, `mbstring`, `gd`, `intl`, `fileinfo` — Apache با `mod_rewrite` (یا Nginx).

## 👥 نقش‌ها و مجوزها

| نقش | کاربرد | دسترسی |
|---|---|---|
| `admin` | مدیر سیستم | همه‌چیز |
| `hr` | کارگزینی | کارکنان، نامه‌ها، مصرف‌ها، گزارش‌ها |
| `finance` | مالی | دسته‌های مالی، مصرف‌ها، گزارش‌ها |
| `user` | کاربر عادی | فقط پروفایل |

مجوزهای ریزدانه (مانند `letters.issue`, `finance.send`, `settings.edit`) روی هر Route قابل اعمال‌اند — جزئیات: [`Docs/03-auth.md`](Docs/03-auth.md)

## 🔒 امنیت

- هش رمز با bcrypt (cost=12) + قفل حساب بعد از ۵ تلاش ناموفق
- 2FA (TOTP/RFC 6238) با کدهای بازیابی — بدون هیچ پکیج خارجی
- CAPTCHA آفلاین + Rate Limit روی ورود و جستجو
- Prepared Statements (بدون emulation)، خروجی‌های Escape‌شده، توکن CSRF
- هدرهای امنیتی (CSP, HSTS, X-Frame-Options, ...) در `.htaccess`
- رویدادنگاری Immutable با IP و User-Agent

سیاست کامل امنیتی و چک‌لیست استقرار: [`Docs/SECURITY.md`](Docs/SECURITY.md)
گزارش آسیب‌پذیری: `security@univ.ac.ir`

## 📚 مستندات

کلیهٔ مستندات در پوشهٔ [`Docs/`](Docs/README.md) نگهداری می‌شود:

| موضوع | فایل |
|---|---|
| معماری و استک | [`Docs/01-architecture.md`](Docs/01-architecture.md) |
| اسکیمای دیتابیس | [`Docs/02-database.md`](Docs/02-database.md) |
| احراز هویت و مجوزها | [`Docs/03-auth.md`](Docs/03-auth.md) |
| Model / Service / Controller | [`Docs/04-models.md`](Docs/04-models.md) · [`05`](Docs/05-services.md) · [`06`](Docs/06-controllers.md) |
| مسیرها (Route Map) | [`Docs/07-routes.md`](Docs/07-routes.md) |
| Viewها و قالب‌ها | [`Docs/08-views.md`](Docs/08-views.md) |
| فرآیندهای کسب‌وکار | [`Docs/09-workflows.md`](Docs/09-workflows.md) |
| **📖 راهنمای کاربری (آموزش کار با نرم‌افزار)** | [`Docs/15-user-guide.md`](Docs/15-user-guide.md) |
| توابع کمکی | [`Docs/10-helpers.md`](Docs/10-helpers.md) |
| امنیت | [`Docs/11-security.md`](Docs/11-security.md) · [`SECURITY.md`](Docs/SECURITY.md) |
| راهنمای توسعه و الگوها | [`Docs/12-extending.md`](Docs/12-extending.md) · [`13`](Docs/13-common-patterns.md) |
| محدودیت‌ها و نقشهٔ راه | [`Docs/14-known-issues.md`](Docs/14-known-issues.md) |
| استقرار | [`Docs/DEPLOY.md`](Docs/DEPLOY.md) |

## 🗒️ نسخه‌بندی و تغییرات

- **نسخهٔ فعلی: `v1.6.0`**
- تاریخچهٔ کامل نسخه‌ها و تغییرات **همیشه** در صفحهٔ [`CHANGELOG.md`](CHANGELOG.md) درج می‌شود.
- صفحهٔ انتشار هر نسخه در [بخش Releases گیت‌هاب](../../releases) منتشر می‌شود.

> **قاعده:** با هر تغییر، ابتدا ورودی مربوط به نسخهٔ در حال توسعه به `CHANGELOG.md` اضافه می‌شود و هنگام انتشار، همان بخش به صفحهٔ Release منتقل می‌گردد.

## 🛠️ توسعه

- افزودن فیلد، صفحه، مجوز یا گزارش جدید: [`Docs/12-extending.md`](Docs/12-extending.md)
- الگوهای کد و چک‌لیست قبل از Commit: [`Docs/13-common-patterns.md`](Docs/13-common-patterns.md)

```bash
# فایل نمونهٔ ایمپورت پرسنل: از داخل برنامه (کارکنان ← ایمپورت ← دانلود نمونه) قابل دریافت است.
```

## 📞 تماس

- توسعه: `dev@univ.ac.ir`
- امنیت: `security@univ.ac.ir`

---

© حوزهٔ فناوری اطلاعات و ارتباطات دانشگاه آزاد اسلامی یزد — تمامی حقوق محفوظ است.
