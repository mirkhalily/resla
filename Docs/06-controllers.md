# 🎮 Controllerها

## ساختار کلی

```php
namespace App\Controllers\Xxx;

class XxxController
{
    public function action(string $id): void
    {
        Csrf::check();

        $v = Validator::make($_POST);
        $v->required('field')->max('field', 255);
        if ($v->fails()) { ... }

        $result = (new XxxService())->doSomething(...);

        Flash::success('...');
        redirect('/path');
    }
}
```

## `HomeController`

| متد | مسیر | توضیح |
|---|---|---|
| `index()` | GET / | صفحهٛ اصلی عمومی — لیست رستوران‌های فعال بدون ورود (واردشده → داشبورد) |

## `AuthController`

| متد | Route | توضیح |
|---|---|---|
| `showLogin()` | GET /login | فرم |
| `login()` | POST /login | پردازش |
| `logout()` | POST /logout | خروج |
| `captcha()` | GET /captcha | تصویر |

منطق `login()`:
1. Rate Limit
2. CAPTCHA (شرطی)
3. `Auth::attempt()`
4. اگر 2FA → `/2fa/challenge`
5. موفق → dashboard

## `DashboardController`

| متد | Route |
|---|---|
| `redirect()` | GET / |
| `index()` | GET /dashboard |

آمارها:
- `employees` — کارکنان فعال
- `letters_in_period` — نامه در دوره‌ی فعلی
- `used_letters` — استفاده‌شده
- `draft_batches` — پیش‌نویس
- `sent_to_finance` — ارسال‌شده
- `users` — کاربران فعال

نمودارها:
- `letters_by_month`
- `amounts_by_month`
- `batches_by_status`
- `top_restaurants`

## `Admin\EmployeeController`

| متد | Route | مجوز |
|---|---|---|
| `index()` | GET /admin/employees | `employees.view` |
| `create()` | GET /admin/employees/create | `employees.edit` |
| `store()` | POST /admin/employees | `employees.edit` |
| `edit($id)` | GET /admin/employees/{id}/edit | `employees.edit` |
| `update($id)` | POST /admin/employees/{id} | `employees.edit` |
| `destroy($id)` | POST /admin/employees/{id}/delete | `employees.edit` |
| `letters($id)` | GET /admin/employees/{id}/letters | `employees.view` |

نکات:
- `index()`: چک دوره + `lettersIssuedMap` برای دکمه‌ی صدور
- `validateInput()`: family_count بین ۱ و ۳۰

## `Admin\RestaurantController`

CRUD + import + referrals.

## `Admin\UserController`

CRUD + permissions.

نکات:
- رمز + تکرار، min 6
- `permissions[]` → JSON
- `destroy()`: مانع حذف خود

## `Admin\ImportController`

مراحل:
- `form()` — فرم آپلود
- `map()` — نگاشت
- `preview()` — پیش‌نمایش
- `confirm()` — اجرا
- `downloadSample()` — دانلود CSV

## `Admin\PeriodController`

| متد | Route |
|---|---|
| `index()` | GET /admin/periods → redirect به settings#tab-periods |
| `create()` | GET /admin/periods/create |
| `store()` | POST /admin/periods |
| `edit($id)` | GET /admin/periods/{id}/edit |
| `update($id)` | POST /admin/periods/{id} |
| `destroy($id)` | POST /admin/periods/{id}/delete |

متد کلیدی: `findOverlap($start, $end, $excludeId)` — چک تداخل.

## `Admin\SettingController`

| متد | Route |
|---|---|
| `edit()` | GET /admin/settings |
| `update()` | POST /admin/settings |
| `letterPreview()` | GET /admin/settings/letter-preview |

## `HR\SearchController`

| متد | Route |
|---|---|
| `index()` | GET /hr/search |
| `query()` | GET /hr/search/query (AJAX) |

پارامتر filter: all/issuable/issued.

## `HR\LetterController`

| متد | Route |
|---|---|
| `index()` | GET /hr/letters |
| `create()` | GET /hr/letters/create |
| `store()` | POST /hr/letters |
| `show($id)` | GET /hr/letters/{id} |
| `print($id)` | GET /hr/letters/{id}/print |
| `cancel($id)` | POST /hr/letters/{id}/cancel |
| `adminEdit($id)` | GET /hr/letters/{id}/admin-edit |
| `adminUpdate($id)` | POST /hr/letters/{id}/admin-edit |
| `adminDelete($id)` | POST /hr/letters/{id}/admin-delete |

`adminDelete()` — cascade:
```php
Database::transaction(function () {
    // حذف finance_batch_items
    // حذف consumption_records
    // soft delete نامه
});
```

## `HR\ConsumptionController`

CRUD + search-unused + confirm/reject.

## `Finance\BatchController`

CRUD + edit + cancel + destroy + export.

`destroy()`: ادمین هر وضعیتی، کاربر عادی فقط draft.

`export()`: CSV با ۷ ستون شامل کد پرسنلی.

## `Report\ReportController`

| متد | Route |
|---|---|
| `letters()` | GET /reports/letters |
| `consumptions()` | GET /reports/consumptions |
| `pendingFinance()` | GET /reports/pending-finance |
| `batches()` | GET /reports/batches |
| `missingLetters()` | GET /reports/missing-letters |
| `exportLettersCsv()` | GET /reports/letters/export |
| `exportConsumptionsCsv()` | GET /reports/consumptions/export |

## `ProfileController`

| متد | Route |
|---|---|
| `index()` | GET /profile |
| `updateProfile()` | POST /profile |
| `showPassword()` | GET /profile/password |
| `updatePassword()` | POST /profile/password |

## `TwoFactorController`

فعال‌سازی، مدیریت، challenge ورود.