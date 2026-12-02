# 🔒 اقدامات امنیتی

## ۱) احراز هویت

| اقدام | پیاده‌سازی |
|---|---|
| Hash رمز | `password_hash(PASSWORD_BCRYPT, cost=12)` |
| Timing Safe | `hash_equals()`, `password_verify()` |
| قفل حساب | ۵ تلاش → ۳۰ دقیقه |
| Rate Limit | IP-based در RateLimiter |
| CAPTCHA | بعد از ۳ تلاش، آفلاین |
| 2FA | TOTP بدون پکیج |
| Session | Secure, HttpOnly, SameSite=Lax |
| Regenerate ID | بعد از ورود + هر ۳۰ دقیقه |

## ۲) مجوزدهی

- RBAC: نقش + مجوزهای اضافی
- Middleware `can:permission` در Routes
- `Auth::can()` در Controllers و Views
- اصل حداقل دسترسی

## ۳) محافظت ورودی

| حمله | محافظت |
|---|---|
| SQL Injection | PDO Prepared Statements + ATTR_EMULATE_PREPARES=false |
| XSS | `e()` در Views + htmlspecialchars |
| CSRF | csrf_field + Csrf::check |
| Mass Assignment | filterColumns در BaseModel |
| Path Traversal | نام فایل تصادفی |
| Open Redirect | redirect فقط داخلی |

## ۴) هدرهای امنیتی

`.htaccess`:
```apache
Strict-Transport-Security: max-age=31536000
X-Content-Type-Options: nosniff
X-Frame-Options: SAMEORIGIN
Referrer-Policy: strict-origin-when-cross-origin
Permissions-Policy: geolocation=(), microphone=(), camera=()
Content-Security-Policy: default-src 'self'; ...
```

## ۵) محافظت فایل‌ها

مسدود از اینترنت:
- `.env`
- `config/`
- `src/`
- `database/`
- `routes/`
- `views/`
- `storage/`

تست:
```bash
curl -I http://localhost/config/database.php  # 403
curl -I http://localhost/.env                 # 403
```

## ۶) Audit Log

همه‌ی اقدامات مهم ثبت می‌شوند:
- ورود/خروج
- صدور/چاپ/ابطال نامه
- ثبت/تأیید/رد مصرف
- ساخت/ارسال/حذف دسته
- تغییر تنظیمات
- ایمپورت
- تغییر کاربر/کارکنان

خصوصیات:
- Immutable (فقط INSERT)
- IP + User-Agent
- Timestamp دقیق
- Before/After (JSONB)

## ۷) بکاپ

- روزانه با Cron
- رمزگذاری GPG (اختیاری)
- تست بازگردانی ماهانه
- نسخه‌ی offsite

## ۸) نقاط ضعف فعلی

- CSP کامل نیست (unsafe-inline)
- install.php اگر حذف نشود
- pgAdmin روی شبکه‌ی production

TODO:
- [ ] CSP کامل با nonce
- [ ] اسکریپت حذف install.php
- [ ] جداسازی pgAdmin

## ۹) چک‌لیست استقرار

```
[ ] HTTPS فعال
[ ] install.php حذف شده
[ ] install-check.php حذف شده
[ ] config/database.php chmod 600
[ ] APP_KEY تغییر داده شده
[ ] رمز admin تغییر کرده
[ ] 2FA فعال برای ادمین
[ ] backup روزانه
[ ] SSL Labs = A یا A+
[ ] تست rate limit
[ ] تست قفل حساب
```