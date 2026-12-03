<?php
/**
 * ابزارهای سیستم — آمار، بکاپ، لاگ‌ها، پاک‌سازی
 * @var array $stats
 */
$fmtBytes = function ($bytes): string {
    $bytes = (float) $bytes;
    if ($bytes <= 0) return '—';
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $i = (int) floor(log($bytes, 1024));
    return fa_digits(number_format($bytes / (1024 ** $i), 1)) . ' ' . $units[$i];
};
$tableLabels = [
    'users'              => 'کاربران',
    'employees'          => 'کارکنان',
    'restaurants'        => 'رستوران‌ها',
    'referral_letters'   => 'معرفی‌نامه‌ها',
    'consumption_records'=> 'مصرف‌ها',
    'finance_batches'    => 'دسته‌های مالی',
    'audit_logs'         => 'رویدادنگاری',
];
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-tools me-1"></i> ابزارهای سیستم</span>
    </div>
    <div class="card-body">

        <!-- ═══ اطلاعات سیستم ═══ -->
        <h6 class="text-primary mb-3">اطلاعات سیستم</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-6">
                <div class="border rounded p-3 text-center h-100" style="background:#f8fafc;">
                    <div class="text-muted small">نسخهٔ PHP</div>
                    <div class="fw-bold"><?= e($stats['php_version']) ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="border rounded p-3 text-center h-100" style="background:#f8fafc;">
                    <div class="text-muted small">حجم دیتابیس</div>
                    <div class="fw-bold"><?= e($stats['db_size']) ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="border rounded p-3 text-center h-100" style="background:#f8fafc;">
                    <div class="text-muted small">فضای آزاد دیسک</div>
                    <div class="fw-bold"><?= e($fmtBytes($stats['disk_free'])) ?></div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="border rounded p-3 text-center h-100" style="background:#f8fafc;">
                    <div class="text-muted small">کل فضای دیسک</div>
                    <div class="fw-bold"><?= e($fmtBytes($stats['disk_total'])) ?></div>
                </div>
            </div>
        </div>

        <!-- ═══ تعداد رکوردها ═══ -->
        <h6 class="text-primary mb-3">تعداد رکوردها</h6>
        <div class="table-responsive mb-4">
            <table class="table table-sm table-hover align-middle">
                <thead>
                    <tr>
                        <th>جدول</th>
                        <th class="text-end">تعداد</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tableLabels as $table => $label): ?>
                        <tr>
                            <td>
                                <?= e($label) ?>
                                <code class="text-muted small"><?= e($table) ?></code>
                            </td>
                            <td class="text-end"><?= money((int) ($stats['counts'][$table] ?? 0)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- ═══ عملیات ═══ -->
        <h6 class="text-primary mb-3">عملیات</h6>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="border rounded p-3 h-100 d-flex flex-column" style="background:#f8fafc;">
                    <strong class="mb-2"><i class="bi bi-download me-1"></i> بکاپ دیتابیس</strong>
                    <p class="text-muted small flex-grow-1">
                        دانلود خروجی SQL کامل دیتابیس با <code>pg_dump</code>.
                        (نیازمند نصب بودن pg_dump روی سرور)
                    </p>
                    <a href="/admin/tools/backup" class="btn btn-sm btn-primary">
                        دانلود بکاپ
                    </a>
                </div>
            </div>
            <div class="col-md-4">
                <div class="border rounded p-3 h-100 d-flex flex-column" style="background:#f8fafc;">
                    <strong class="mb-2"><i class="bi bi-file-text me-1"></i> فایل‌های لاگ</strong>
                    <p class="text-muted small flex-grow-1">
                        مشاهدهٔ ۵۰۰ خط آخر هر فایل لاگ.
                    </p>
                    <div class="d-flex gap-1 flex-wrap">
                        <a href="/admin/tools/log/app" class="btn btn-sm btn-outline-secondary">app</a>
                        <a href="/admin/tools/log/cleanup" class="btn btn-sm btn-outline-secondary">cleanup</a>
                        <a href="/admin/tools/log/backup" class="btn btn-sm btn-outline-secondary">backup</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="border rounded p-3 h-100 d-flex flex-column" style="background:#f8fafc;">
                    <strong class="mb-2"><i class="bi bi-trash me-1"></i> پاک‌سازی</strong>
                    <p class="text-muted small flex-grow-1">
                        حذف فایل‌های موقت ایمپورت قدیمی و پاک‌سازی تلاش‌های ورود منقضی.
                    </p>
                    <form method="POST" action="/admin/tools/cleanup"
                          onsubmit="return confirm('پاک‌سازی انجام شود؟');">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-outline-danger">اجرای پاک‌سازی</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="text-muted small mt-4">
            <i class="bi bi-info-circle me-1"></i>
            سرور: <?= e($stats['server']) ?>
        </div>
    </div>
</div>
