<?php
$u = \App\Auth::user();
$route = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$is = fn(string $prefix) => str_starts_with($route, $prefix) ? 'active' : '';
$settings = \App\Models\Setting::get();
?>
<aside class="sidebar">
    <div class="brand">
        <i class="bi bi-building-fill me-2"></i>
        <?= e($settings['university_name']) ?>
    </div>

    <div class="section-title">عمومی</div>
    <a href="/dashboard" class="<?= $is('/dashboard') ?: $is('/') ?>">
        <i class="bi bi-speedometer2"></i> داشبورد
    </a>
    <a href="/help" class="<?= $is('/help') ?>">
        <i class="bi bi-question-circle"></i> راهنما
    </a>

    <?php if ($u && \App\Auth::can('employees.view')): ?>
        <div class="section-title">کارگزینی</div>
        <a href="/admin/employees" class="<?= $is('/admin/employees') ?>">
            <i class="bi bi-people"></i> کارکنان
        </a>
        <?php if (\App\Auth::can('letters.view')): ?>
            <a href="/hr/letters" class="<?= $is('/hr/letters') ?>">
                <i class="bi bi-file-earmark-text"></i> معرفی‌نامه‌ها
            </a>
        <?php endif; ?>
        <?php if (\App\Auth::can('consumptions.view')): ?>
            <a href="/hr/consumptions" class="<?= $is('/hr/consumptions') ?>">
                <i class="bi bi-receipt"></i> استفاده شده‌ها
            </a>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($u && \App\Auth::canAny(['restaurants.view', 'users.view', 'settings.edit', 'periods.manage', 'audit.view', 'tools.manage'])): ?>
        <div class="section-title">مدیریت</div>
        <?php if (\App\Auth::can('restaurants.view')): ?>
            <a href="/admin/restaurants" class="<?= $is('/admin/restaurants') ?>">
                <i class="bi bi-shop"></i> رستوران‌ها
            </a>
        <?php endif; ?>
        <?php if (\App\Auth::can('users.view')): ?>
            <a href="/admin/users" class="<?= $is('/admin/users') ?>">
                <i class="bi bi-person-badge"></i> کاربران
            </a>
        <?php endif; ?>
        <?php if (\App\Auth::can('settings.edit')): ?>
            <a href="/admin/settings" class="<?= $is('/admin/settings') ?>">
                <i class="bi bi-gear"></i> تنظیمات
            </a>
        <?php endif; ?>
        <?php if (\App\Auth::can('audit.view')): ?>
            <a href="/admin/audit" class="<?= $is('/admin/audit') ?>">
                <i class="bi bi-journal-text"></i> رویدادنگاری
            </a>
        <?php endif; ?>
        <?php if (\App\Auth::can('tools.manage')): ?>
            <a href="/admin/tools" class="<?= $is('/admin/tools') ?>">
                <i class="bi bi-tools"></i> ابزارهای سیستم
            </a>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($u && \App\Auth::can('finance.view')): ?>
        <div class="section-title">مالی</div>
        <a href="/finance/batches" class="<?= $is('/finance/batches') ?>">
            <i class="bi bi-cash-coin"></i> دسته‌های مالی
        </a>
        <a href="/reports/pending-finance" class="<?= $is('/reports/pending') ?>">
            <i class="bi bi-hourglass-split"></i> در انتظار ارسال
        </a>
    <?php endif; ?>

    <?php if ($u && \App\Auth::can('reports.view')): ?>
        <div class="section-title">گزارش‌ها</div>
        <a href="/reports/letters" class="<?= $is('/reports/letters') ?>">
            <i class="bi bi-graph-up"></i> نامه‌ها
        </a>
        <a href="/reports/consumptions" class="<?= $is('/reports/consumptions') ?>">
            <i class="bi bi-bar-chart"></i> استفاده‌ها
        </a>
        <a href="/reports/batches" class="<?= $is('/reports/batches') ?>">
            <i class="bi bi-list-check"></i> دسته‌ها
        </a>
    <?php endif; ?>
</aside>