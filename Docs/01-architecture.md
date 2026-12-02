# 🏗️ معماری سامانه

## فهرست
1. [استک فنی](#استک-فنی)
2. [ساختار پوشه‌ها](#ساختار-پوشهها)
3. [جریان درخواست](#جریان-درخواست)
4. [لایه‌های معماری](#لایههای-معماری)
5. [الگوهای طراحی](#الگوهای-طراحی)

## استک فنی

| لایه | تکنولوژی | نسخه |
|---|---|---|
| **زبان** | PHP | 8.2+ |
| **Framework** | بدون Framework — PHP خالص | — |
| **دیتابیس** | PostgreSQL | 17 |
| **وب‌سرور** | Apache (cPanel) یا Nginx | `.htaccess` |
| **PHP-FPM** | php:8.2-fpm | Docker |
| **کش/صف** | ندارد (Session در فایل) | — |
| **Composer** | اختیاری — فقط برای XLSX | 2.x |
| **Frontend** | Bootstrap 5 RTL + jQuery | CDN یا Local |
| **نمودار** | Chart.js | 4.4 |
| **تاریخ شمسی** | Custom (بدون پکیج) | — |
| **PDF** | Print by Browser | — |

### چرا بدون Framework؟
- استقرار ساده روی هاست اشتراکی
- عدم وابستگی به Composer برای هسته
- کنترل کامل روی همه‌ی کوئری‌ها
- حجم کمتر، سرعت بالاتر

## ساختار پوشه‌ها

```
resla/                  ← ریشهٔ وب‌سرور (public_html)
├── index.php
├── .htaccess
├── assets/
│   ├── css/
│   ├── js/
│   └── fonts/
├── uploads/
├── storage/
│   ├── logs/
│   └── tmp/
├── config/
│   ├── config.php
│   └── database.php
├── src/
│   ├── bootstrap.php
│   ├── Router.php
│   ├── Database.php
│   ├── Auth.php
│   ├── Csrf.php
│   ├── Captcha.php
│   ├── RateLimiter.php
│   ├── AuditLog.php
│   ├── Validator.php
│   ├── NationalId.php
│   ├── JalaliDate.php
│   ├── SerialNumber.php
│   ├── Flash.php
│   ├── Totp.php
│   ├── helpers.php
│   ├── Models/
│   │   ├── BaseModel.php
│   │   ├── User.php
│   │   ├── Employee.php
│   │   ├── Restaurant.php
│   │   ├── Setting.php
│   │   ├── Period.php
│   │   ├── ReferralLetter.php
│   │   ├── Consumption.php
│   │   ├── FinanceBatch.php
│   │   └── ImportLog.php
│   ├── Services/
│   │   ├── LetterService.php
│   │   ├── ConsumptionService.php
│   │   ├── FinanceService.php
│   │   ├── ImportService.php
│   │   └── RestaurantImportService.php
│   └── Controllers/
│       ├── AuthController.php
│       ├── DashboardController.php
│       ├── ProfileController.php
│       ├── TwoFactorController.php
│       ├── Admin/
│       │   ├── EmployeeController.php
│       │   ├── RestaurantController.php
│       │   ├── UserController.php
│       │   ├── ImportController.php
│       │   ├── PeriodController.php
│       │   ├── SettingController.php
│       │   ├── AuditController.php
│       │   └── ToolsController.php
│       ├── HR/
│       │   ├── SearchController.php
│       │   ├── LetterController.php
│       │   └── ConsumptionController.php
│       ├── Finance/
│       │   └── BatchController.php
│       └── Report/
│           └── ReportController.php
├── routes/
│   └── web.php
├── views/
│   ├── layouts/
│   ├── auth/
│   ├── admin/
│   ├── hr/
│   ├── finance/
│   ├── reports/
│   ├── letters/
│   ├── profile/
│   └── errors/
├── database/
│   ├── schema.sql
│   ├── seed.sql
│   └── migration_*.sql
└── Docs/
```

## جریان درخواست

```
Browser
  │ HTTP
  ▼
Nginx
  │ /index.php
  ▼
public/index.php  (Front Controller)
  │ require
  ▼
src/bootstrap.php  (autoloader + session + DB)
  │ new Router()
  ▼
routes/web.php  (ثبت مسیرها)
  │ dispatch()
  ▼
Router  (middleware → controller)
  │
  ▼
Controller  (اعتبارسنجی + فراخوانی Service)
  │
  ▼
Service  (منطق کسب‌وکار + تراکنش)
  │
  ▼
Model  (کوئری + SQL)
  │
  ▼
Database  (PDO wrapper)
  │
  ▼
PostgreSQL
  │
  ▼
View  (views/*.php)
  │ HTML
  ▼
Browser
```

## لایه‌های معماری

### ۱) لایه‌ی نمایش (Views)
- فایل‌های PHP در `views/`
- بدون منطق کسب‌وکار
- فقط نمایش + فرم
- همیشه از `e()` برای escape

### ۲) لایه‌ی کنترل (Controllers)
- دریافت درخواست
- اعتبارسنجی با `Validator`
- فراخوانی Service
- ریدایرکت یا رندر View
- هرگز کوئری مستقیم نمی‌زنند

### ۳) لایه‌ی منطق (Services)
- منطق کسب‌وکار
- تراکنش‌ها با `Database::transaction()`
- قفل ردیف با `FOR UPDATE`
- فراخوانی Model
- هرگز با `$_POST` یا `$_GET` کار نمی‌کنند

### ۴) لایه‌ی داده (Models)
- کوئری‌های SQL
- متدهای جستجو
- Prepared Statements
- هرگز منطق کسب‌وکار ندارند

### ۵) لایه‌ی زیرساخت
- `Database` — PDO wrapper
- `Router` — مسیریاب
- `Auth` — احراز هویت
- `Validator` — اعتبارسنجی
- `helpers` — توابع کمکی

## الگوهای طراحی

| الگو | محل استفاده |
|---|---|
| **Front Controller** | `index.php` |
| **Active Record (سبک)** | Modelها |
| **Service Layer** | `Services/` |
| **Repository** | `Model::query` methods |
| **Dependency Injection (ساده)** | Controller → Service |
| **Singleton** | `Database::pdo()`, `Auth::user()` |
| **Static Factory** | `Model::find()`, `Model::create()` |
| **Soft Delete** | `deleted_at` در همه‌ی موجودیت‌ها |
| **Snapshot** | فیلدهای `*_snapshot` در نامه/مصرف |
| **Whitelist** | `$allowedOrder`, `$fillable` (در BaseModel) |