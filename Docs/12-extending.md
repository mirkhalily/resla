# 🚀 راهنمای توسعه

## فهرست
1. [افزودن فیلد به موجودیت](#۱-افزودن-فیلد-به-موجودیت)
2. [افزودن صفحه‌ی جدید](#۲-افزودن-صفحهی-جدید)
3. [افزودن مجوز جدید](#۳-افزودن-مجوز-جدید)
4. [افزودن گزارش](#۴-افزودن-گزارش)
5. [افزودن API](#۵-افزودن-api)
6. [عملیات جدید دسته مالی](#۶-عملیات-جدید-دسته-مالی)

## ۱) افزودن فیلد به موجودیت

مثال: افزودن «گروه شغلی» به کارکنان.

### گام ۱: Migration

`database/migration_add_job_group.sql`:
```sql
ALTER TABLE employees
    ADD COLUMN IF NOT EXISTS job_group VARCHAR(100);
```

```bash
docker compose exec -T db psql -U prk -d prk < database/migration_add_job_group.sql
```

### گام ۲: Model

`src/Models/Employee.php`:
```php
protected static array $allowedOrder = [
    'id', 'first_name', 'last_name',
    'job_group',  // ← اضافه
];

// در upsertByNationalId:
'job_group' => $data['job_group'] ?? null,
```

### گام ۳: Controller

```php
'job_group' => fa_normalize(trim((string) ($data['job_group'] ?? ''))) ?: null,
```

### گام ۴: View

`views/admin/employees/form.php`:
```php
<div class="col-md-4">
    <label class="form-label">گروه شغلی</label>
    <input type="text" name="job_group"
           value="<?= $val('job_group', $employee['job_group'] ?? '') ?>"
           class="form-control">
</div>
```

`views/admin/employees/index.php`:
```php
<th>گروه شغلی</th>
<td class="small"><?= e($emp['job_group'] ?? '—') ?></td>
```

### گام ۵: Import

`src/Services/ImportService.php`:
```php
// TARGET_FIELDS:
'job_group' => 'گروه شغلی',

// HEADER_MAP:
'job_group' => 'job_group',
'گروه_شغلی' => 'job_group',
'گروهشغلی'  => 'job_group',
```

## ۲) افزودن صفحه‌ی جدید

مثال: «آمار ماهانه».

### گام ۱: Controller

`src/Controllers/Report/MonthlyStatsController.php`:
```php
<?php
namespace App\Controllers\Report;

use App\Controllers\Controller;
use App\Database;

class MonthlyStatsController
{
    public function index(): void
    {
        $stats = Database::select("...");
        view_layout('app', 'reports.monthly-stats', [
            'stats' => $stats,
            'title' => 'آمار ماهانه',
        ]);
    }
}
```

### گام ۲: Route

```php
$router->get('/reports/monthly-stats',
    [\App\Controllers\Report\MonthlyStatsController::class, 'index'],
    ['auth', 'can:reports.view']);
```

### گام ۳: View

`views/reports/monthly-stats.php`:
```php
<div class="card">
    <div class="card-header">آمار ماهانه</div>
    <div class="card-body">...</div>
</div>
```

### گام ۴: منو

`views/layouts/partials/sidebar.php`:
```php
<a href="/reports/monthly-stats" class="<?= $is('/reports/monthly-stats') ?>">
    <i class="bi bi-bar-chart"></i> آمار ماهانه
</a>
```

## ۳) افزودن مجوز جدید

### گام ۱: `src/Auth.php`

```php
public const PERMISSIONS = [
    'monthly-stats.view' => 'مشاهده آمار ماهانه',
];

public const ROLE_DEFAULTS = [
    'hr' => [
        'monthly-stats.view',
    ],
];
```

### گام ۲: Route

```php
$router->get('/reports/monthly-stats', [...], ['auth', 'can:monthly-stats.view']);
```

### گام ۳: View

```php
<?php if (\App\Auth::can('monthly-stats.view')): ?>
    <a href="...">آمار</a>
<?php endif; ?>
```

فرم کاربر خودکار مجوز جدید را نمایش می‌دهد.

## ۴) افزودن گزارش

مشابه صفحه‌ی جدید:
- متد در `ReportController`
- View در `views/reports/`
- لینک در Sidebar

## ۵) افزودن API

### Controller

```php
public function list(): void
{
    if (!Auth::user()) {
        json_response(['error' => 'unauthorized'], 401);
    }
    $employees = \App\Models\Employee::allWithPaginate('', null, 1);
    json_response(['data' => $employees['data']]);
}
```

### Route

```php
$router->get('/api/v1/employees', [Api\V1\EmployeesController::class, 'list'], ['auth']);
```

## ۶) عملیات جدید دسته مالی

مثال: «ارسال مجدد».

### Service

```php
public function resend(int $batchId): array
{
    return Database::transaction(function () use ($batchId) {
        $batch = Database::selectOne(
            "SELECT * FROM finance_batches WHERE id = :id FOR UPDATE",
            ['id' => $batchId]
        );
        if (!$batch) return ['ok' => false, 'error' => 'یافت نشد.'];
        if ($batch['status'] !== 'canceled') {
            return ['ok' => false, 'error' => 'فقط ابطال‌شده.'];
        }
        Database::execute(
            "UPDATE finance_batches SET status = 'sent', sent_to_finance_at = NOW() WHERE id = :id",
            ['id' => $batchId]
        );
        AuditLog::record('finance.batch_resent', 'FinanceBatch', $batchId);
        return ['ok' => true];
    });
}
```

### Controller

```php
public function resend(string $id): void
{
    Csrf::check();
    $result = (new FinanceService())->resend((int) $id);
    if (!$result['ok']) Flash::error($result['error']);
    else Flash::success('ارسال مجدد انجام شد.');
    redirect('/finance/batches/' . (int) $id);
}
```

### Route

```php
$router->post('/finance/batches/{id}/resend',
    [BatchController::class, 'resend'],
    ['auth', 'can:finance.send']);
```

### View

```php
<?php if ($batch['status'] === 'canceled' && \App\Auth::can('finance.send')): ?>
    <form method="POST" action="/finance/batches/<?= (int) $batch['id'] ?>/resend">
        <?= csrf_field() ?>
        <button class="btn btn-success btn-sm">ارسال مجدد</button>
    </form>
<?php endif; ?>
```

## قواعد طلایی

1. همیشه `e()` در View
2. همیشه `Csrf::check()` در POST
3. همیشه `Validator` برای ورودی
4. همیشه Prepared Statements
5. همیشه `Database::transaction()` برای عملیات چندمرحله‌ای
6. همیشه `FOR UPDATE` برای جلوگیری از race
7. هرگز `$_POST` در Service
8. هرگز منطق کسب‌وکار در Model
9. هرگز کوئری در View
10. هرگز `md5()`/`sha1()` برای رمز