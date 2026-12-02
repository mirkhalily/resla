# راهنمای استقرار روی هاست اشتراکی (Pure PHP)

> **محیط هدف:** cPanel + Apache + PHP 8.2 + PostgreSQL  
> **بدون نیاز به Composer، SSH، یا Docker**

---

## ۱) چک‌لیست هاست

از cPanel بررسی کنید:

| مورد | کجا | انتظار |
|---|---|---|
| PHP 8.2+ | `MultiPHP Manager` | ✅ |
| `pdo_pgsql` | `Select PHP Version → Extensions` | ✅ |
| `mbstring`, `gd`, `intl`, `fileinfo` | همان صفحه | ✅ |
| PostgreSQL | `PostgreSQL Databases` | ✅ |
| `mod_rewrite` | `Apache Modules` | ✅ |

---

## ۲) ساخت دیتابیس

**cPanel → PostgreSQL Databases:**

1. **Database:** `referral_db` → `cpaneluser_referral_db`
2. **User:** `referral_user` → `cpaneluser_referral_user`
3. **Password:** ۲۴ کاراکتر تصادفی (ذخیره کنید!)
4. **Add User to Database** → `ALL PRIVILEGES`

**ثبت اطلاعات:**
```
DB_HOST:     localhost
DB_PORT:     5432
DB_NAME:     cpaneluser_referral_db
DB_USER:     cpaneluser_referral_user
DB_PASSWORD: [رمز ذخیره‌شده]
```

---

## ۳) آپلود فایل‌ها

**از File Manager:**

1. به `public_html` بروید
2. فایل‌های پروژه را آپلود کنید
3. فایل zip را **Extract** کنید
4. مطمئن شوید `.htaccess` هم آپلود شده (فایل مخفی)

### ساختار نهایی

```
public_html/
├── index.php
├── .htaccess
├── assets/
├── config/
├── src/
├── routes/
├── views/
├── database/
├── uploads/         → chmod 755
└── storage/         → chmod 755
    └── logs/
```

---

## ۴) تنظیم اتصال دیتابیس

فایل `config/database.php` را ویرایش کنید:

```php
return [
    'driver'   => 'pgsql',
    'host'     => 'localhost',
    'port'     => '5432',
    'database' => 'cpaneluser_referral_db',
    'username' => 'cpaneluser_referral_user',
    'password' => 'رمز-۲۴-کاراکتری',
    'charset'  => 'utf8',
];
```

**دسترسی:**
```bash
chmod 600 config/database.php
```

---

## ۵) اجرای Schema و Seed

### روش الف — از phpPgAdmin

1. cPanel → **phpPgAdmin**
2. ورود با کاربر دیتابیس
3. انتخاب دیتابیس
4. تب **SQL** → محتوای `database/schema.sql` را paste و Execute کنید
5. سپس `database/seed.sql`

### روش ب — از Terminal

```bash
psql -h localhost -U cpaneluser_referral_user -d cpaneluser_referral_db -f database/schema.sql
psql -h localhost -U cpaneluser_referral_user -d cpaneluser_referral_db -f database/seed.sql
```

### ساخت هش رمز ادمین

**قبل از اجرای seed.sql:**

```bash
php -r "echo password_hash('YourStrongPassword!14', PASSWORD_BCRYPT, ['cost'=>12]) . PHP_EOL;"
```

خروجی (`$2y$12$...`) را در `seed.sql` جایگزین `$2y$12$REPLACE...` کنید.

---

## ۶) دانلود فونت‌ها

```bash
cd public_html/assets/fonts
wget https://github.com/rastikerdar/vazirmatn/raw/master/fonts/ttf/Vazirmatn-Regular.ttf
wget https://github.com/rastikerdar/vazirmatn/raw/master/fonts/ttf/Vazirmatn-Bold.ttf
```

اگر wget نبود، از طریق FTP دو فایل را آپلود کنید.

> ⚠️ بدون فونت: PDF فارسی خراب می‌شود و CAPTCHA از فونت fallback استفاده می‌کند (کیفیت پایین‌تر).

---

## ۷) دسترسی‌ها

از File Manager → Permissions:

```
public_html/                     → 755
public_html/config/              → 755
public_html/config/database.php  → 600  ← حساس
public_html/storage/             → 755
public_html/storage/logs/        → 755
public_html/uploads/             → 755
```

اگر Permission denied دیدید، `775` امتحان کنید.

---

## ۸) SSL

**cPanel → SSL/TLS Status:**

```
Run AutoSSL
```

اگر نداشت:

```
SSL/TLS → Let's Encrypt → Issue
```

**⚠️ بعد از SSL، در `config/config.php` مطمئن شوید:**

```php
'session_secure' => true,   // فقط HTTPS
```

---

## ۹) تست نهایی

| # | تست | انتظار |
|---|---|---|
| ۱ | `https://yourdomain.com` | صفحه ورود |
| ۲ | `https://yourdomain.com/.env` | **403** |
| ۳ | `https://yourdomain.com/config/database.php` | **403** |
| ۴ | `https://yourdomain.com/database/` | **403** |
| ۵ | `https://yourdomain.com/src/` | **403** |
| ۶ | ورود با admin | داشبورد |
| ۷ | CAPTCHA | تصویر نمایش داده می‌شود |
| ۸ | صدور نامه | PDF فارسی درست |
| ۹ | ایمپورت CSV | موفق |
| ۱۰ | SSL Labs | A یا A+ |

---

## ۱۰) پشتیبان‌گیری

### روش ساده — Cron Job

از cPanel → Cron Jobs:

```
0 2 * * * pg_dump -h localhost -U cpaneluser_referral_user cpaneluser_referral_db | gzip > /home/cpaneluser/backups/db_$(date +\%Y\%m\%d).sql.gz
```

**قبلش پوشه بسازید:**
```bash
mkdir -p ~/backups
chmod 700 ~/backups
```

### بازگردانی (تست ماهانه!)

```bash
gunzip -c ~/backups/db_YYYYMMDD.sql.gz | psql -h localhost -U cpaneluser_referral_user -d cpaneluser_referral_db
```

---

## ۱۱) به‌روزرسانی نسخه

```bash
# ۱) بکاپ
pg_dump ... > backup.sql.gz

# ۲) بکاپ فایل‌ها (از File Manager zip بگیرید)

# ۳) آپلود فایل‌های جدید (فقط فایل‌های تغییریافته)

# ۴) اگر schema تغییر کرد:
psql ... -f database/migrations/YYYYMMDD_xxx.sql

# ۵) تست
```

---

## 🆘 خطاهای رایج

| خطا | علت | راه‌حل |
|---|---|---|
| `500` | خطای PHP یا DB | `storage/logs/app.log` را ببینید |
| `could not find driver` | pdo_pgsql غیرفعال | cPanel Extensions |
| `Permission denied` | دسترسی غلط | `chmod 755 storage` |
| `Class not found` | autoload یا فایل جا افتاده | ساختار پوشه را چک کنید |
| `404` روی همه چیز | `.htaccess` نیست | مطمئن شوید آپلود شده |
| CAPTCHA نمی‌آید | `gd` غیرفعال | Extensions |
| PDF فارسی خراب | فونت نیست | `assets/fonts/` چک کنید |
| Session کار نمی‌کند | `storage/` قابل نوشتن نیست | `chmod 755 storage` |

**دیدن لاگ خطا:**
```bash
tail -50 public_html/storage/logs/app.log
```

---

## ✅ چک‌لیست امنیتی

قبل از تحویل:

- [ ] رمز ادمین تغییر کرده
- [ ] `chmod 600 config/database.php`
- [ ] `.env`، `config/`، `src/`، `database/` → 403 از مرورگر
- [ ] HTTPS فعال
- [ ] `session_secure = true` در config
- [ ] بکاپ روزانه فعال
- [ ] بازگردانی تست شده
- [ ] لاگ‌ها بررسی شده
- [ ] فونت‌ها آپلود شده
- [ ] Rate limit تست شده
- [ ] قفل حساب تست شده

---

**موفق باشید! 🎉**