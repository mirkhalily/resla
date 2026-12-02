# 🔒 سیاست امنیتی — سامانه معرفی‌نامه (Pure PHP)

---

## 🚨 گزارش آسیب‌پذیری

**قبل از افشای عمومی، به `security@univ.ac.ir` ایمیل بزنید.**

در گزارش بگنجانید:
- نوع آسیب‌پذیری (XSS, SQLi, CSRF, IDOR, ...)
- مسیر آسیب‌پذیر
- مراحل بازتولید
- اثر (impact)
- PoC (در صورت امکان)

**زمان رفع هدف:**

| شدت | زمان |
|---|---|
| 🔴 Critical | ۷۲ ساعت |
| 🟠 High | ۷ روز |
| 🟡 Medium | ۳۰ روز |
| 🟢 Low | ۹۰ روز |

**مجاز:** تست روی نسخه‌ی خودتان، با هماهنگی روی staging  
**غیرمجاز:** تست روی production، DoS، مهندسی اجتماعی

---

## 🛡️ اقدامات امنیتی پیاده‌شده

### ۱) احراز هویت

| مکانیزم | پیاده‌سازی |
|---|---|
| CAPTCHA | `src/Captcha.php` (آفلاین با GD) |
| Rate Limit IP | `src/RateLimiter.php` (Session + DB) |
| قفل حساب | `src/Auth.php` (۵ تلاش → ۳۰ دقیقه) |
| Hash رمز | `password_hash(PASSWORD_BCRYPT, cost=12)` |
| Timing Safe | `hash_equals()` |

### ۲) Session

```php
// config/config.php
'session_secure'   => true,    // فقط HTTPS
'session_httponly' => true,    // JS دسترسی ندارد
'session_samesite' => 'Lax',   // CSRF
'session_lifetime' => 1800,    // ۳۰ دقیقه
```

- `session_regenerate_id()` بعد از ورود
- چرخش هر ۳۰ دقیقه
- پاکسازی کامل در logout

### ۳) محافظت از ورودی

| حمله | محافظت |
|---|---|
| **SQL Injection** | PDO Prepared Statements + `PDO::ATTR_EMULATE_PREPARES => false` |
| **XSS** | `htmlspecialchars` در `e()` helper، استفاده در همه‌ی Viewها |
| **CSRF** | توکن در همه‌ی POSTها + `hash_equals` |
| **Mass Assignment** | Whitelist صریح در Validator + کنترلرها |
| **Path Traversal** | نام فایل تصادفی در آپلود |
| **Open Redirect** | `redirect()` فقط با مسیر داخلی |

**ممنوع مطلق:**

```php
// ❌ هرگز
eval($_POST['x']);
exec($_POST['cmd']);
DB::raw($_GET['id']);
echo $_GET['name'];

// ✅ جایگزین
htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$stmt = $pdo->prepare("SELECT * FROM t WHERE id = ?");
$stmt->execute([$id]);
```

### ۴) مجوزدهی

- نقش‌ها: `admin`, `hr`, `finance`, `user`
- Middleware در `Router::runMiddleware`:
  - `auth` — ورود اجباری
  - `admin` — فقط ادمین
  - `hr` — ادمین + کارگزینی
  - `finance` — ادمین + مالی
- **همه‌ی** routeهای حساس دارای middleware
- **همه‌ی** Modelها با `find` + بررسی نقش قبل از هر تغییر

### ۵) هدرهای امنیتی

در `.htaccess`:

```apache
Header set Strict-Transport-Security "max-age=31536000; includeSubDomains"
Header set X-Content-Type-Options "nosniff"
Header set X-Frame-Options "SAMEORIGIN"
Header set Referrer-Policy "strict-origin-when-cross-origin"
Header set Permissions-Policy "geolocation=(), microphone=(), camera=()"
Header set Content-Security-Policy "default-src 'self'; ..."
```

### ۶) مسدودسازی دسترسی مستقیم

`.htaccess`:

```apache
<FilesMatch "\.(env|md|sql|log|sh|json|lock)$">
    Require all denied
</FilesMatch>
RedirectMatch 403 ^/(config|src|routes|views|database|storage)(/|$)
```

**تست:**
```
https://yourdomain.com/config/database.php  → 403
https://yourdomain.com/database/schema.sql  → 403
```

### ۷) Audit Log

هر اقدام مهم در جدول `audit_logs` ثبت می‌شود:

- ورود موفق / ناموفق
- قفل حساب
- صدور / چاپ / ابطال نامه
- ثبت / تأیید / رد مصرف
- ساخت / ارسال / ابطال دسته
- تغییر تنظیمات
- ایمپورت اکسل
- تغییر کاربر/پرسنل

**خصوصیات:**
- **Immutable** — فقط INSERT
- IP + User-Agent + timestamp
- `before` / `after` (JSONB)
- نگهداری حداقل ۱ سال

### ۸) بکاپ

- روزانه با Cron
- رمزگذاری GPG (اختیاری)
- تست بازگردانی ماهانه (اجباری)
- نسخه‌ی offsite (توصیه اکید)

### ۹) حفاظت داده

- کد ملی برای غیرادمین: `***4567***` (`NationalId::mask`)
- رمز عبور: **هرگز** نمایش داده نمی‌شود
- در Audit Log: ماسک
- `config/database.php` → `chmod 600`

---

## 👨‍💻 بهترین روش‌ها برای توسعه‌دهندگان

### قواعد طلایی

1. ✅ **همیشه** `e()` برای خروجی HTML
2. ✅ **همیشه** `Csrf::check()` در POST
3. ✅ **همیشه** `Validator` برای ورودی
4. ✅ **همیشه** Prepared Statements
5. ✅ **همیشه** `Database::transaction()` برای عملیات چندمرحله‌ای
6. ❌ **هرگز** `eval`, `exec`, `system`
7. ❌ **هرگز** `$pdo->query("... $input ...")`
8. ❌ **هرگز** `echo $userInput;`
9. ❌ **هرگز** `md5()` یا `sha1()` برای رمز
10. ❌ **هرگز** `rand()` برای توکن (از `random_bytes` استفاده کن)

### نمونه‌ی کد ایمن

```php
// ✅ درست
public function store(): void
{
    Csrf::check();

    $v = Validator::make($_POST);
    $v->required('first_name')->max('first_name', 100);
    if ($v->fails()) {
        foreach ($v->errors() as $e) Flash::error($e);
        redirect('/admin/employees/create');
    }

    $data = $v->validated();
    $id = Employee::create($data);
    AuditLog::record('employee.created', 'Employee', $id, null, $data);
}

// ❌ غلط
public function store(): void
{
    Database::execute("INSERT INTO employees (name) VALUES ('{$_POST['name']}')");
    echo "Created {$_POST['name']}";
}
```

### بررسی پیش از commit

- [ ] همه‌ی `$_GET`, `$_POST`, `$_FILES` از Validator عبور می‌کنند
- [ ] همه‌ی خروجی‌ها با `e()` ماسک می‌شوند
- [ ] همه‌ی POSTها `Csrf::check()` دارند
- [ ] همه‌ی کوئری‌ها Prepared Statements
- [ ] همه‌ی عملیات چندمرحله‌ای در تراکنش
- [ ] لاگ‌های جدید در AuditLog

---

## ✅ چک‌لیست امنیتی استقرار

### احراز هویت
- [ ] رمز ادمین تغییر کرده (≥۱۴ کاراکتر)
- [ ] `session_secure = true`
- [ ] `session_httponly = true`
- [ ] `session_samesite = 'Lax'`
- [ ] CAPTCHA کار می‌کند
- [ ] قفل حساب بعد از ۵ تلاش تست شده
- [ ] Rate limit روی login و search تست شده

### سطح وب
- [ ] HTTPS اجباری
- [ ] SSL Labs = A یا A+
- [ ] `.env` / `config/` / `src/` → 403
- [ ] هدرهای امنیتی فعال (با `curl -I` چک کنید)
- [ ] `Options -Indexes` در `.htaccess`
- [ ] `chmod 600 config/database.php`

### دیتابیس
- [ ] رمز DB ≥ ۲۴ کاراکتر
- [ ] کاربر DB `SUPERUSER` نیست
- [ ] فقط از localhost
- [ ] بکاپ روزانه
- [ ] **بازگردانی تست شده**

### اپلیکیشن
- [ ] Audit Log پر می‌شود
- [ ] UNIQUE روی `finance_batch_items.consumption_record_id` تست شده
- [ ] UNIQUE روی `consumption_records.referral_letter_id` تست شده
- [ ] Snapshot نرخ کار می‌کند
- [ ] کد ملی برای غیرادمین ماسک است

---

## 🚨 پاسخ به حادثه

### ۱) تشخیص
- ورود مشکوک → `audit_logs` + `login_attempts`
- خطاهای زیاد → `storage/logs/app.log`

### ۲) مهار

```bash
# مسدود کردن IP
# cPanel → IP Blocker → Add → 1.2.3.4

# غیرفعال کردن کاربر
# از پنل ادمین → users → ویرایش → غیرفعال

# حالت تعمیر (خاموش کردن دستی)
# در public_html/index.php:
# die('در حال تعمیر');
```

### ۳) بازیابی
- بازگردانی از بکاپ تأییدشده
- تغییر همه‌ی رمزها
- بررسی صحت داده

### ۴) مستندسازی
- لاگ کامل حادثه (۹۰ روز)
- تصمیمات و چرایی
- درس‌آموخته

---

## 🔐 حریم خصوصی

| داده | هدف | نگهداری |
|---|---|---|
| نام، کد ملی | شناسایی | تا حذف + ۵ سال |
| تعداد خانواده | محاسبه‌ی مبلغ | تا حذف + ۵ سال |
| IP, User-Agent | امنیت | ۱ سال |
| Login Attempts | امنیت | ۳۰ روز |

**عدم اشتراک‌گذاری** با هیچ شخص ثالث تجاری.  
**فقط** با اجازه‌ی کتبی دانشگاه.

---

## 📅 ممیزی دوره‌ای

| دوره | کار |
|---|---|
| **روزانه** | چک خطاها، بکاپ |
| **هفتگی** | بررسی `audit_logs`، فضای دیسک |
| **ماهانه** | تست بازگردانی، بررسی `login_attempts` |
| **فصلی** | تغییر رمزها، بازبینی دسترسی‌ها |
| **سالانه** | ممیزی کامل، تست نفوذ |

---

## 📞 تماس

- **آسیب‌پذیری:** `security@univ.ac.ir`
- **توسعه:** `dev@univ.ac.ir`

---

**امنیت یک فرآیند است، نه یک محصول.** 🛡️