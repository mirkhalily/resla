<?php
/**
 * ثبت همه‌ی مسیرها
 * @var Router $router
 */

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\ProfileController;
use App\Controllers\TwoFactorController;
use App\Controllers\Admin\EmployeeController;
use App\Controllers\Admin\RestaurantController;
use App\Controllers\Admin\UserController;
use App\Controllers\Admin\ImportController;
use App\Controllers\Admin\PeriodController;
use App\Controllers\Admin\SettingController;
use App\Controllers\Admin\AuditController;
use App\Controllers\Admin\ToolsController;
use App\Controllers\HR\SearchController;
use App\Controllers\HR\LetterController;
use App\Controllers\HR\ConsumptionController;
use App\Controllers\Finance\BatchController;
use App\Controllers\Report\ReportController;

// ═══════════════════════════════════════════════════════
// عمومی (مهمان)
// ═══════════════════════════════════════════════════════
$router->get('/login',   [AuthController::class, 'showLogin'], ['guest']);
$router->post('/login',  [AuthController::class, 'login'],     ['guest']);
$router->get('/captcha', [AuthController::class, 'captcha']);   // بدون middleware
$router->post('/logout', [AuthController::class, 'logout'],    ['auth']);

// ═══════════════════════════════════════════════════════
// 2FA (چالش ورود)
// ═══════════════════════════════════════════════════════
$router->get('/2fa/challenge',  [TwoFactorController::class, 'challenge'],   ['guest']);
$router->post('/2fa/challenge', [TwoFactorController::class, 'verifyLogin'], ['guest']);

// ═══════════════════════════════════════════════════════
// داشبورد
// ═══════════════════════════════════════════════════════
$router->get('/',          [DashboardController::class, 'redirect'], ['auth']);
$router->get('/dashboard', [DashboardController::class, 'index'],    ['auth']);

// ═══════════════════════════════════════════════════════
// پروفایل کاربر (تغییر رمز، 2FA)
// ═══════════════════════════════════════════════════════
$router->get('/profile',          [ProfileController::class, 'index'],          ['auth']);
$router->post('/profile',         [ProfileController::class, 'updateProfile'],  ['auth']);
$router->get('/profile/password', [ProfileController::class, 'showPassword'],   ['auth']);
$router->post('/profile/password',[ProfileController::class, 'updatePassword'], ['auth']);

$router->get('/profile/2fa/setup',          [TwoFactorController::class, 'setup'],             ['auth']);
$router->post('/profile/2fa/enable',        [TwoFactorController::class, 'enable'],            ['auth']);
$router->get('/profile/2fa/manage',         [TwoFactorController::class, 'setup'],             ['auth']);
$router->get('/profile/2fa/recovery-codes', [TwoFactorController::class, 'showRecoveryCodes'], ['auth']);
$router->post('/profile/2fa/disable',       [TwoFactorController::class, 'disable'],           ['auth']);

// ═══════════════════════════════════════════════════════
// کارکنان
// ═══════════════════════════════════════════════════════
$router->get('/admin/employees',               [EmployeeController::class, 'index'],   ['auth','can:employees.view']);
$router->get('/admin/employees/{id}/letters',  [EmployeeController::class, 'letters'], ['auth','can:employees.view']);
$router->get('/admin/employees/create',        [EmployeeController::class, 'create'],  ['auth','can:employees.edit']);
$router->post('/admin/employees',              [EmployeeController::class, 'store'],   ['auth','can:employees.edit']);
$router->get('/admin/employees/{id}/edit',     [EmployeeController::class, 'edit'],    ['auth','can:employees.edit']);
$router->post('/admin/employees/{id}',         [EmployeeController::class, 'update'],  ['auth','can:employees.edit']);
$router->post('/admin/employees/{id}/delete',  [EmployeeController::class, 'destroy'], ['auth','can:employees.edit']);

// ═══════════════════════════════════════════════════════
// ایمپورت پرسنل
// ═══════════════════════════════════════════════════════
$router->get('/admin/import',           [ImportController::class, 'form'],           ['auth','can:employees.import']);
$router->get('/admin/import/sample',    [ImportController::class, 'downloadSample'], ['auth','can:employees.import']);
$router->post('/admin/import/map',      [ImportController::class, 'map'],            ['auth','can:employees.import']);
$router->post('/admin/import/preview',  [ImportController::class, 'preview'],        ['auth','can:employees.import']);
$router->post('/admin/import/confirm',  [ImportController::class, 'confirm'],        ['auth','can:employees.import']);

// ═══════════════════════════════════════════════════════
// رستوران‌ها ⚡ permission-based
// ⚠️ import و referrals قبل از {id}
// ═══════════════════════════════════════════════════════
$router->get('/admin/restaurants/import',           [RestaurantController::class, 'importForm'],    ['auth','can:restaurants.import']);
$router->post('/admin/restaurants/import/preview',  [RestaurantController::class, 'importPreview'], ['auth','can:restaurants.import']);
$router->post('/admin/restaurants/import/confirm',  [RestaurantController::class, 'importConfirm'], ['auth','can:restaurants.import']);

$router->get('/admin/restaurants',                  [RestaurantController::class, 'index'],     ['auth','can:restaurants.view']);
$router->get('/admin/restaurants/create',           [RestaurantController::class, 'create'],    ['auth','can:restaurants.manage']);
$router->post('/admin/restaurants',                 [RestaurantController::class, 'store'],     ['auth','can:restaurants.manage']);
$router->get('/admin/restaurants/{id}/referrals',   [RestaurantController::class, 'referrals'], ['auth','can:restaurants.view']);
$router->get('/admin/restaurants/{id}/edit',        [RestaurantController::class, 'edit'],      ['auth','can:restaurants.manage']);
$router->post('/admin/restaurants/{id}',            [RestaurantController::class, 'update'],    ['auth','can:restaurants.manage']);
$router->post('/admin/restaurants/{id}/delete',     [RestaurantController::class, 'destroy'],   ['auth','can:restaurants.manage']);

// ═══════════════════════════════════════════════════════
// کاربران ⚡ permission-based
// ═══════════════════════════════════════════════════════
$router->get('/admin/users',              [UserController::class, 'index'],   ['auth','can:users.view']);
$router->get('/admin/users/create',       [UserController::class, 'create'],  ['auth','can:users.manage']);
$router->post('/admin/users',             [UserController::class, 'store'],   ['auth','can:users.manage']);
$router->get('/admin/users/{id}/edit',    [UserController::class, 'edit'],    ['auth','can:users.manage']);
$router->post('/admin/users/{id}',        [UserController::class, 'update'],  ['auth','can:users.manage']);
$router->post('/admin/users/{id}/delete', [UserController::class, 'destroy'], ['auth','can:users.manage']);
$router->post('/admin/users/{id}/unlock', [UserController::class, 'unlock'],  ['auth','can:users.manage']);

// ═══════════════════════════════════════════════════════
// ابزارها ⚡ permission-based
// ═══════════════════════════════════════════════════════
$router->get('/admin/tools',            [ToolsController::class, 'index'],          ['auth','can:tools.manage']);
$router->get('/admin/tools/backup',     [ToolsController::class, 'downloadBackup'], ['auth','can:tools.manage']);
$router->get('/admin/tools/log/{file}', [ToolsController::class, 'viewLog'],        ['auth','can:tools.manage']);
$router->post('/admin/tools/cleanup',   [ToolsController::class, 'cleanup'],        ['auth','can:tools.manage']);
// ═══════════════════════════════════════════════════════
// دوره‌ها
// ═══════════════════════════════════════════════════════
$router->get('/admin/periods',              [PeriodController::class, 'index'],   ['auth','can:periods.manage']);
$router->get('/admin/periods/create',       [PeriodController::class, 'create'],  ['auth','can:periods.manage']);
$router->post('/admin/periods',             [PeriodController::class, 'store'],   ['auth','can:periods.manage']);
$router->get('/admin/periods/{id}/edit',    [PeriodController::class, 'edit'],    ['auth','can:periods.manage']);
$router->post('/admin/periods/{id}',        [PeriodController::class, 'update'],  ['auth','can:periods.manage']);
$router->post('/admin/periods/{id}/delete', [PeriodController::class, 'destroy'], ['auth','can:periods.manage']);

// ═══════════════════════════════════════════════════════
// تنظیمات
// ═══════════════════════════════════════════════════════
$router->get('/admin/settings',                [SettingController::class, 'edit'],          ['auth','can:settings.edit']);
$router->post('/admin/settings',               [SettingController::class, 'update'],        ['auth','can:settings.edit']);
$router->get('/admin/settings/letter-preview', [SettingController::class, 'letterPreview'], ['auth','can:settings.edit']);

// ═══════════════════════════════════════════════════════
// Audit / Tools
// ═══════════════════════════════════════════════════════
$router->get('/admin/audit', [AuditController::class, 'index'], ['auth','can:audit.view']);

$router->get('/admin/tools',            [ToolsController::class, 'index'],          ['auth','admin']);
$router->get('/admin/tools/backup',     [ToolsController::class, 'downloadBackup'], ['auth','admin']);
$router->get('/admin/tools/log/{file}', [ToolsController::class, 'viewLog'],        ['auth','admin']);
$router->post('/admin/tools/cleanup',   [ToolsController::class, 'cleanup'],        ['auth','admin']);

// ═══════════════════════════════════════════════════════
// جستجوی کارمند
// ═══════════════════════════════════════════════════════
$router->get('/hr/search',       [SearchController::class, 'index'], ['auth','can:letters.view']);
$router->get('/hr/search/query', [SearchController::class, 'query'], ['auth','can:letters.view']);

// ═══════════════════════════════════════════════════════
// نامه‌ها
// ⚠️ مسیر pdf حذف شده — فقط print (چاپ از مرورگر)
// ═══════════════════════════════════════════════════════
$router->get('/hr/letters',                    [LetterController::class, 'index'],       ['auth','can:letters.view']);
$router->get('/hr/letters/create',             [LetterController::class, 'create'],      ['auth','can:letters.issue']);
$router->post('/hr/letters',                   [LetterController::class, 'store'],       ['auth','can:letters.issue']);
$router->get('/hr/letters/{id}',               [LetterController::class, 'show'],        ['auth','can:letters.view']);
$router->get('/hr/letters/{id}/print',         [LetterController::class, 'print'],       ['auth','can:letters.print']);
$router->post('/hr/letters/{id}/cancel',       [LetterController::class, 'cancel'],      ['auth','can:letters.edit']);

$router->get('/hr/letters/{id}/admin-edit',    [LetterController::class, 'adminEdit'],   ['auth','can:letters.edit']);
$router->post('/hr/letters/{id}/admin-edit',   [LetterController::class, 'adminUpdate'], ['auth','can:letters.edit']);
$router->post('/hr/letters/{id}/admin-delete', [LetterController::class, 'adminDelete'], ['auth','can:letters.delete']);

// ═══════════════════════════════════════════════════════
// استفاده‌ها
// ═══════════════════════════════════════════════════════
$router->get('/hr/consumptions',                [ConsumptionController::class, 'index'],         ['auth','can:consumptions.view']);
$router->get('/hr/consumptions/create',         [ConsumptionController::class, 'create'],        ['auth','can:consumptions.edit']);
$router->get('/hr/consumptions/search-unused',  [ConsumptionController::class, 'searchUnused'],  ['auth','can:consumptions.edit']);
$router->post('/hr/consumptions',               [ConsumptionController::class, 'store'],         ['auth','can:consumptions.edit']);
$router->post('/hr/consumptions/{id}/confirm',  [ConsumptionController::class, 'confirm'],       ['auth','can:consumptions.edit']);
$router->post('/hr/consumptions/{id}/reject',   [ConsumptionController::class, 'reject'],        ['auth','can:consumptions.edit']);

// ═══════════════════════════════════════════════════════
// مالی
// ═══════════════════════════════════════════════════════
$router->get('/finance/batches',              [BatchController::class, 'index'],   ['auth','can:finance.view']);
$router->get('/finance/batches/preview',      [BatchController::class, 'preview'], ['auth','can:finance.create']);
$router->post('/finance/batches',             [BatchController::class, 'store'],   ['auth','can:finance.create']);

$router->get('/finance/batches/{id}',         [BatchController::class, 'show'],    ['auth','can:finance.view']);
$router->get('/finance/batches/{id}/edit',    [BatchController::class, 'edit'],    ['auth','can:finance.edit']);
$router->post('/finance/batches/{id}/edit',   [BatchController::class, 'update'],  ['auth','can:finance.edit']);
$router->post('/finance/batches/{id}/send',   [BatchController::class, 'send'],    ['auth','can:finance.send']);
$router->post('/finance/batches/{id}/cancel', [BatchController::class, 'cancel'],  ['auth','can:finance.delete']);
$router->post('/finance/batches/{id}/delete', [BatchController::class, 'destroy'], ['auth','can:finance.delete']);
$router->get('/finance/batches/{id}/export',  [BatchController::class, 'export'],  ['auth','can:finance.view']);

// ═══════════════════════════════════════════════════════
// گزارش‌ها
// ═══════════════════════════════════════════════════════
$router->get('/reports/letters',             [ReportController::class, 'letters'],              ['auth','can:reports.view']);
$router->get('/reports/consumptions',        [ReportController::class, 'consumptions'],         ['auth','can:reports.view']);
$router->get('/reports/pending-finance',     [ReportController::class, 'pendingFinance'],       ['auth','can:reports.view']);
$router->get('/reports/batches',             [ReportController::class, 'batches'],              ['auth','can:reports.view']);
$router->get('/reports/missing-letters',     [ReportController::class, 'missingLetters'],       ['auth','can:reports.view']);
$router->get('/reports/letters/export',      [ReportController::class, 'exportLettersCsv'],     ['auth','can:reports.view']);
$router->get('/reports/consumptions/export', [ReportController::class, 'exportConsumptionsCsv'],['auth','can:reports.view']);