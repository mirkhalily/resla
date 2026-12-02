# 🛠️ توابع کمکی

## `src/helpers.php`

### عمومی

| تابع | توضیح |
|---|---|
| `cfg($key, $default)` | خواندن تنظیم |
| `e($value)` | Escape HTML |
| `redirect($url)` | ریدایرکت |
| `back()` | بازگشت |
| `view($name, $data)` | رندر view |
| `view_layout($layout, $name, $data)` | رندر با layout |
| `json_response($data, $status)` | JSON |
| `is_ajax()` | AJAX? |
| `post($key, $default)` | POST |
| `get($key, $default)` | GET |
| `old($key, $default)` | old input |
| `render_flashes()` | نمایش flash |
| `page_url($page)` | لینک صفحه |

### CSRF

| تابع | توضیح |
|---|---|
| `csrf_token()` | توکن |
| `csrf_field()` | input hidden |

### CAPTCHA

| تابع | توضیح |
|---|---|
| `captcha_src()` | URL تصویر |

### فارسی

| تابع | توضیح | مثال |
|---|---|---|
| `fa_digits($value)` | ارقام فارسی | 123 → ۱۲۳ |
| `fa_normalize($str)` | ي→ی، ك→ک | علي → علی |
| `digits_to_latin($str)` | ارقام لاتین | ۱۲۳ → 123 |
| `jdate($date, $format)` | تاریخ شمسی | ۱۴۰۳/۰۵/۱۲ |
| `money($number)` | عدد با کاما | ۱,۲۳۴,۵۶۷ |

### امنیت

| تابع | توضیح |
|---|---|
| `client_ip()` | IP واقعی |
| `safe_unlink($path)` | حذف امن |
| `arr_get($arr, $key, $default)` | خواندن آرایه |

## `src/NationalId.php`

| متد | توضیح |
|---|---|
| `normalize($id)` | حذف غیرارقام |
| `isValid($id)` | چک‌سام |
| `mask($id)` | ماسک |

## `src/JalaliDate.php`

| متد | توضیح |
|---|---|
| `toJalali($gy, $gm, $gd)` | میلادی → شمسی |
| `toGregorian($jy, $jm, $jd)` | شمسی → میلادی |
| `format($datetime, $format)` | نمایش شمسی |
| `parse($jalali)` | ۱۴۰۳/۰۵/۱۲ → Y-m-d |
| `today($format)` | امروز |

## `src/SerialNumber.php`

| متد | توضیح |
|---|---|
| `nextLetter()` | شماره نامه |
| `nextFinanceBatch()` | شماره دسته |

## `src/Validator.php`

### متدها

| متد | مثال |
|---|---|
| `required($field)` | `$v->required('name')` |
| `max($field, $n)` | `$v->max('name', 255)` |
| `min($field, $n)` | `$v->min('password', 6)` |
| `integer($field)` | `$v->integer('count')` |
| `between($field, $min, $max)` | `$v->between('family_count', 1, 30)` |
| `nationalId($field)` | `$v->nationalId('national_id')` |
| `dateJalali($field)` | `$v->dateJalali('visit_date')` |
| `email($field)` | `$v->email('email')` |
| `in($field, $values)` | `$v->in('role', ['admin','hr'])` |

### استفاده

```php
$v = Validator::make($_POST);
$v->required('name')->max('name', 255)
  ->required('email')->email('email');

if ($v->fails()) {
    foreach ($v->errors() as $err) Flash::error($err);
    redirect('/back');
}

$data = $v->validated();
```

Validator خودکار:
- ارقام فارسی → لاتین
- حروف عربی → فارسی
- حذف _token و _method

## `src/Flash.php`

```php
Flash::success('پیام');
Flash::error('پیام');
Flash::warning('پیام');
Flash::info('پیام');
```

## `src/Csrf.php`

```php
Csrf::token();
Csrf::field();
Csrf::verify($token);
Csrf::check();
```

## `src/AuditLog.php`

```php
AuditLog::record(
    'letter.issued',
    'ReferralLetter',
    $letterId,
    $before,
    $after,
    'success',
    'پیام'
);
```