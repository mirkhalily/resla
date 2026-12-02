# 🎨 الگوهای کد

## الگوی Controller

```php
public function action(string $id): void
{
    Csrf::check();

    $v = Validator::make($_POST);
    $v->required('name')->max('name', 255);
    if ($v->fails()) {
        foreach ($v->errors() as $err) Flash::error($err);
        $_SESSION['_old'] = $_POST;
        redirect('/back');
    }

    $result = (new XxxService())->doSomething($v->validated());

    if (!$result['ok']) {
        Flash::error($result['error']);
        redirect('/back');
    }

    Flash::success('موفق');
    redirect('/success-page');
}
```

## الگوی Service

```php
public function doSomething(...): array
{
    return Database::transaction(function () use (...) {
        $row = Database::selectOne(
            "SELECT * FROM t WHERE id = :id FOR UPDATE",
            ['id' => $id]
        );
        if (!$row) return ['ok' => false, 'error' => '...'];

        if ($row['status'] === 'invalid') {
            return ['ok' => false, 'error' => '...'];
        }

        $newId = Database::insertReturningId(
            "INSERT INTO ... RETURNING id",
            [...]
        );

        AuditLog::record('entity.action', 'Entity', $newId, ...);

        return ['ok' => true, 'id' => $newId];
    });
}
```

## الگوی Model

```php
public static function findSomething(int $id): ?array
{
    return Database::selectOne(
        "SELECT * FROM table_name
         WHERE id = :id
           AND deleted_at IS NULL
         LIMIT 1",
        ['id' => $id]
    );
}

public static function listWithFilters(...): array
{
    $cond = [];
    $params = [];

    if ($x !== '') {
        $cond[] = "column = :x";
        $params['x'] = $x;
    }

    $whereSql = implode(' AND ', $cond);

    return Database::select(
        "SELECT * FROM table
         WHERE deleted_at IS NULL
         " . ($whereSql ? " AND ({$whereSql})" : '') . "
         ORDER BY created_at DESC
         LIMIT 20 OFFSET 0",
        $params
    );
}
```

## الگوی View با فرم

```php
<?php
$old = $_SESSION['_old'] ?? [];
unset($_SESSION['_old']);
$val = fn($k, $d = '') => e($old[$k] ?? $d);
?>

<div class="card">
    <div class="card-header">عنوان</div>
    <div class="card-body">
        <form method="POST" action="/endpoint">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label">فیلد <span class="text-danger">*</span></label>
                <input type="text" name="field"
                       value="<?= $val('field', $entity['field'] ?? '') ?>"
                       class="form-control" required>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button class="btn btn-primary">ذخیره</button>
                <a href="/back" class="btn btn-outline-secondary">انصراف</a>
            </div>
        </form>
    </div>
</div>
```

## الگوی لیست

```php
<div class="card">
    <div class="card-header d-flex justify-content-between">
        <span>عنوان</span>
        <a href="/create" class="btn btn-sm btn-primary">
            <i class="bi bi-plus-lg me-1"></i> افزودن
        </a>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-4">
                <input type="text" name="q" value="<?= e($search) ?>"
                       class="form-control form-control-sm"
                       placeholder="جستجو...">
            </div>
            <div class="col-md-2">
                <button class="btn btn-sm btn-dark w-100">فیلتر</button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr><th>...</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($result['data'])): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">
                            موردی یافت نشد.
                        </td></tr>
                    <?php else: ?>
                        <?php foreach ($result['data'] as $row): ?>
                            <tr>...</tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php require __DIR__ . '/../../layouts/partials/pagination.php'; ?>
    </div>
</div>
```

## الگوی جستجوی AJAX

```javascript
(function () {
    var input = document.getElementById('search');
    var results = document.getElementById('results');
    var timer = null;

    input.addEventListener('input', function () {
        clearTimeout(timer);
        var q = input.value.trim();
        if (q.length < 2) return;
        timer = setTimeout(search, 400);
    });

    function search() {
        fetch('/endpoint?q=' + encodeURIComponent(input.value.trim()), {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            // رندر نتایج
        });
    }
})();
```

## چک‌لیست قبل از Commit

```
[ ] CSRF در همه‌ی POSTها
[ ] Validator برای همه‌ی ورودی‌ها
[ ] e() در همه‌ی خروجی‌ها
[ ] AuditLog برای اقدامات مهم
[ ] Database::transaction() برای عملیات چندمرحله‌ای
[ ] FOR UPDATE برای جلوگیری از race
[ ] Session ریدایرکت درست
[ ] Flash پیام مناسب
[ ] تست با data واقعی
```

## قواعد نام‌گذاری

| نوع | الگو | مثال |
|---|---|---|
| Controller | `XxxController` | `EmployeeController` |
| Service | `XxxService` | `LetterService` |
| Model | `Xxx` | `Employee` |
| Action | `camelCase` | `index`, `store` |
| Route | `kebab-case` | `/admin/employees` |
| View | `snake_case.php` | `index.php` |
| DB Table | `snake_case_plural` | `employees` |
| DB Column | `snake_case` | `first_name` |
| CSS Class | `kebab-case` | `stat-card` |