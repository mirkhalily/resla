# 🗺️ نقشه‌ی کامل مسیرها

## عمومی

```php
GET  /login              → AuthController@showLogin      [guest]
POST /login              → AuthController@login          [guest]
GET  /captcha            → AuthController@captcha        []
POST /logout             → AuthController@logout         [auth]

GET  /2fa/challenge      → TwoFactorController@challenge   [guest]
POST /2fa/challenge      → TwoFactorController@verifyLogin [guest]

GET  /                   → DashboardController@redirect   [auth]
GET  /dashboard          → DashboardController@index      [auth]
```

## پروفایل

```php
GET  /profile                 → ProfileController@index            [auth]
POST /profile                 → ProfileController@updateProfile    [auth]
GET  /profile/password        → ProfileController@showPassword     [auth]
POST /profile/password        → ProfileController@updatePassword   [auth]

GET  /profile/2fa/setup          → TwoFactorController@setup             [auth]
POST /profile/2fa/enable         → TwoFactorController@enable            [auth]
GET  /profile/2fa/manage         → TwoFactorController@setup             [auth]
GET  /profile/2fa/recovery-codes → TwoFactorController@showRecoveryCodes [auth]
POST /profile/2fa/disable        → TwoFactorController@disable           [auth]
```

## کارکنان

```php
GET  /admin/employees               → EmployeeController@index    [auth|can:employees.view]
GET  /admin/employees/{id}/letters  → EmployeeController@letters  [auth|can:employees.view]
GET  /admin/employees/create        → EmployeeController@create   [auth|can:employees.edit]
POST /admin/employees               → EmployeeController@store    [auth|can:employees.edit]
GET  /admin/employees/{id}/edit     → EmployeeController@edit     [auth|can:employees.edit]
POST /admin/employees/{id}          → EmployeeController@update   [auth|can:employees.edit]
POST /admin/employees/{id}/delete   → EmployeeController@destroy  [auth|can:employees.edit]
```

## ایمپورت پرسنل

```php
GET  /admin/import            → ImportController@form           [auth|admin]
GET  /admin/import/sample     → ImportController@downloadSample [auth|admin]
POST /admin/import/map        → ImportController@map            [auth|admin]
POST /admin/import/preview    → ImportController@preview        [auth|admin]
POST /admin/import/confirm    → ImportController@confirm        [auth|admin]
```

## رستوران‌ها

```php
GET  /admin/restaurants/import           → RestaurantController@importForm    [auth|admin]
POST /admin/restaurants/import/preview   → RestaurantController@importPreview [auth|admin]
POST /admin/restaurants/import/confirm   → RestaurantController@importConfirm [auth|admin]

GET  /admin/restaurants                  → RestaurantController@index      [auth|admin]
GET  /admin/restaurants/create           → RestaurantController@create     [auth|admin]
POST /admin/restaurants                  → RestaurantController@store      [auth|admin]
GET  /admin/restaurants/{id}/referrals   → RestaurantController@referrals  [auth|admin]
GET  /admin/restaurants/{id}/edit        → RestaurantController@edit       [auth|admin]
POST /admin/restaurants/{id}             → RestaurantController@update     [auth|admin]
POST /admin/restaurants/{id}/delete      → RestaurantController@destroy    [auth|admin]
```

## کاربران

```php
GET  /admin/users              → UserController@index   [auth|admin]
GET  /admin/users/create       → UserController@create  [auth|admin]
POST /admin/users              → UserController@store   [auth|admin]
GET  /admin/users/{id}/edit    → UserController@edit    [auth|admin]
POST /admin/users/{id}         → UserController@update  [auth|admin]
POST /admin/users/{id}/delete  → UserController@destroy [auth|admin]
POST /admin/users/{id}/unlock  → UserController@unlock  [auth|admin]
```

## دوره‌ها

```php
GET  /admin/periods              → PeriodController@index   [auth|can:periods.manage]
GET  /admin/periods/create       → PeriodController@create  [auth|can:periods.manage]
POST /admin/periods              → PeriodController@store   [auth|can:periods.manage]
GET  /admin/periods/{id}/edit    → PeriodController@edit    [auth|can:periods.manage]
POST /admin/periods/{id}         → PeriodController@update  [auth|can:periods.manage]
POST /admin/periods/{id}/delete  → PeriodController@destroy [auth|can:periods.manage]
```

## تنظیمات

```php
GET  /admin/settings                 → SettingController@edit          [auth|can:settings.edit]
POST /admin/settings                 → SettingController@update        [auth|can:settings.edit]
GET  /admin/settings/letter-preview  → SettingController@letterPreview [auth|can:settings.edit]
```

## رویدادنگاری و ابزارها

```php
GET  /admin/audit    → AuditController@index  [auth|can:audit.view]

GET  /admin/tools            → ToolsController@index          [auth|admin]
GET  /admin/tools/backup     → ToolsController@downloadBackup [auth|admin]
GET  /admin/tools/log/{file} → ToolsController@viewLog        [auth|admin]
POST /admin/tools/cleanup    → ToolsController@cleanup        [auth|admin]
```

## جستجوی کارمند

```php
GET  /hr/search        → SearchController@index  [auth|can:letters.view]
GET  /hr/search/query  → SearchController@query  [auth|can:letters.view]
```

## نامه‌ها

```php
GET  /hr/letters                     → LetterController@index       [auth|can:letters.view]
GET  /hr/letters/create              → LetterController@create      [auth|can:letters.issue]
POST /hr/letters                     → LetterController@store       [auth|can:letters.issue]
GET  /hr/letters/{id}                → LetterController@show        [auth|can:letters.view]
GET  /hr/letters/{id}/print          → LetterController@print       [auth|can:letters.print]
POST /hr/letters/{id}/cancel         → LetterController@cancel      [auth|can:letters.edit]

GET  /hr/letters/{id}/admin-edit     → LetterController@adminEdit   [auth|can:letters.edit]
POST /hr/letters/{id}/admin-edit     → LetterController@adminUpdate [auth|can:letters.edit]
POST /hr/letters/{id}/admin-delete   → LetterController@adminDelete [auth|can:letters.delete]
```

## مصرف‌ها

```php
GET  /hr/consumptions                → ConsumptionController@index        [auth|can:consumptions.view]
GET  /hr/consumptions/create         → ConsumptionController@create       [auth|can:consumptions.edit]
GET  /hr/consumptions/search-unused  → ConsumptionController@searchUnused [auth|can:consumptions.edit]
POST /hr/consumptions                → ConsumptionController@store        [auth|can:consumptions.edit]
POST /hr/consumptions/{id}/confirm   → ConsumptionController@confirm      [auth|can:consumptions.edit]
POST /hr/consumptions/{id}/reject    → ConsumptionController@reject       [auth|can:consumptions.edit]
```

## مالی

```php
GET  /finance/batches              → BatchController@index   [auth|can:finance.view]
GET  /finance/batches/preview      → BatchController@preview [auth|can:finance.create]
POST /finance/batches              → BatchController@store   [auth|can:finance.create]

GET  /finance/batches/{id}         → BatchController@show    [auth|can:finance.view]
GET  /finance/batches/{id}/edit    → BatchController@edit    [auth|can:finance.edit]
POST /finance/batches/{id}/edit    → BatchController@update  [auth|can:finance.edit]
POST /finance/batches/{id}/send    → BatchController@send    [auth|can:finance.send]
POST /finance/batches/{id}/cancel  → BatchController@cancel  [auth|can:finance.delete]
POST /finance/batches/{id}/delete  → BatchController@destroy [auth|can:finance.delete]
GET  /finance/batches/{id}/export  → BatchController@export  [auth|can:finance.view]
```

## گزارش‌ها

```php
GET  /reports/letters               → ReportController@letters               [auth|can:reports.view]
GET  /reports/consumptions          → ReportController@consumptions          [auth|can:reports.view]
GET  /reports/pending-finance       → ReportController@pendingFinance       [auth|can:reports.view]
GET  /reports/batches               → ReportController@batches               [auth|can:reports.view]
GET  /reports/missing-letters       → ReportController@missingLetters        [auth|can:reports.view]
GET  /reports/letters/export        → ReportController@exportLettersCsv      [auth|can:reports.view]
GET  /reports/consumptions/export   → ReportController@exportConsumptionsCsv [auth|can:reports.view]
```