<?php
$u = \App\Auth::user();
$route = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$is = fn(string $prefix) => str_starts_with($route, $prefix) ? 'active' : '';
$settings = \App\Models\Setting::get();
?>
<aside class="sidebar">
    <div class="brand">
        <i class="bi bi-building-fill me-2"></i>
        <span class="brand-text"><?= e($settings['university_name']) ?></span>
    </div>

    <div class="section-title">عمومی</div>
    <a title="داشبورد" href="/dashboard" class="<?= $is('/dashboard') ?: $is('/') ?>">
        <i class="bi bi-speedometer2"></i> <span class="link-text">داشبورد</span>
    </a>
    <a title="راهنما" href="/help" class="<?= $is('/help') ?>">
        <i class="bi bi-question-circle"></i> <span class="link-text">راهنما</span>
    </a>

    <?php if ($u && \App\Auth::can('employees.view')): ?>
        <div class="section-title">کارگزینی</div>
        <a title="کارکنان" href="/admin/employees" class="<?= $is('/admin/employees') ?>">
            <i class="bi bi-people"></i> <span class="link-text">کارکنان</span>
        </a>
        <?php if (\App\Auth::can('letters.view')): ?>
            <a title="معرفی‌نامه‌ها" href="/hr/letters" class="<?= $is('/hr/letters') ?>">
                <i class="bi bi-file-earmark-text"></i> <span class="link-text">معرفی‌نامه‌ها</span>
            </a>
        <?php endif; ?>
        <?php if (\App\Auth::can('consumptions.view')): ?>
            <a title="استفاده شده‌ها" href="/hr/consumptions" class="<?= $is('/hr/consumptions') ?>">
                <i class="bi bi-receipt"></i> <span class="link-text">استفاده شده‌ها</span>
            </a>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($u && \App\Auth::canAny(['restaurants.view', 'users.view', 'settings.edit', 'periods.manage', 'audit.view', 'tools.manage'])): ?>
        <div class="section-title">مدیریت</div>
        <?php if (\App\Auth::can('restaurants.view')): ?>
            <a title="رستوران‌ها" href="/admin/restaurants" class="<?= $is('/admin/restaurants') ?>">
                <i class="bi bi-shop"></i> <span class="link-text">رستوران‌ها</span>
            </a>
        <?php endif; ?>
        <?php if (\App\Auth::can('users.view')): ?>
            <a title="کاربران" href="/admin/users" class="<?= $is('/admin/users') ?>">
                <i class="bi bi-person-badge"></i> <span class="link-text">کاربران</span>
            </a>
        <?php endif; ?>
        <?php if (\App\Auth::can('settings.edit')): ?>
            <a title="تنظیمات" href="/admin/settings" class="<?= $is('/admin/settings') ?>">
                <i class="bi bi-gear"></i> <span class="link-text">تنظیمات</span>
            </a>
        <?php endif; ?>
        <?php if (\App\Auth::can('audit.view')): ?>
            <a title="رویدادنگاری" href="/admin/audit" class="<?= $is('/admin/audit') ?>">
                <i class="bi bi-journal-text"></i> <span class="link-text">رویدادنگاری</span>
            </a>
        <?php endif; ?>
        <?php if (\App\Auth::can('tools.manage')): ?>
            <a title="ابزارهای سیستم" href="/admin/tools" class="<?= $is('/admin/tools') ?>">
                <i class="bi bi-tools"></i> <span class="link-text">ابزارهای سیستم</span>
            </a>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($u && \App\Auth::can('finance.view')): ?>
        <div class="section-title">مالی</div>
        <a title="دسته‌های مالی" href="/finance/batches" class="<?= $is('/finance/batches') ?>">
            <i class="bi bi-cash-coin"></i> <span class="link-text">دسته‌های مالی</span>
        </a>
        <a title="در انتظار ارسال" href="/reports/pending-finance" class="<?= $is('/reports/pending') ?>">
            <i class="bi bi-hourglass-split"></i> <span class="link-text">در انتظار ارسال</span>
        </a>
    <?php endif; ?>

    <?php if ($u && \App\Auth::can('reports.view')): ?>
        <div class="section-title">گزارش‌ها</div>
        <a title="نامه‌ها" href="/reports/letters" class="<?= $is('/reports/letters') ?>">
            <i class="bi bi-graph-up"></i> <span class="link-text">نامه‌ها</span>
        </a>
        <a title="استفاده‌ها" href="/reports/consumptions" class="<?= $is('/reports/consumptions') ?>">
            <i class="bi bi-bar-chart"></i> <span class="link-text">استفاده‌ها</span>
        </a>
        <a title="دسته‌ها" href="/reports/batches" class="<?= $is('/reports/batches') ?>">
            <i class="bi bi-list-check"></i> <span class="link-text">دسته‌ها</span>
        </a>
    <?php endif; ?>
</aside>