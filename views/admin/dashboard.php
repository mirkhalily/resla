<?php
$u = \App\Auth::user();
$statusLabels = ['issued' => 'صادر شده', 'printed' => 'چاپ شده', 'canceled' => 'ابطال شده'];
?>

<!-- ═══════════ خوش‌آمدگویی ═══════════ -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h5 class="mb-1 fw-bold">سلام، <?= e($u['full_name'] ?? $u['username']) ?></h5>
        <div class="text-muted small">
            <i class="bi bi-calendar3 me-1"></i>
            <?= e(\App\JalaliDate::today('l Y/m/d')) ?>
        </div>
    </div>
    <?php if (\App\Auth::can('letters.issue')): ?>
        <a href="/hr/letters/create" class="btn btn-primary btn-sm">
            <i class="bi bi-file-earmark-plus me-1"></i> صدور معرفی‌نامه
        </a>
    <?php endif; ?>
</div>

<!-- ═══════════ ردیف ۱: ۶ آمار اصلی ═══════════ -->
<div class="row g-3">
    <div class="col-md-4 col-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="label">کارکنان فعال</div>
                    <div class="num"><?= money($stats['employees']) ?></div>
                </div>
                <div class="stat-icon"><i class="bi bi-people-fill"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="label">صادره در دوره</div>
                    <div class="num"><?= money($stats['letters_in_period']) ?></div>
                    <?php if ($activePeriod): ?>
                        <div class="small text-muted" style="font-size:10px;"><?= e($activePeriod['title']) ?></div>
                    <?php endif; ?>
                </div>
                <div class="stat-icon"><i class="bi bi-file-earmark-text-fill"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="label">نامه‌های استفاده‌شده</div>
                    <div class="num"><?= money($stats['used_letters']) ?></div>
                </div>
                <div class="stat-icon"><i class="bi bi-receipt"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="label">دسته‌های پیش‌نویس</div>
                    <div class="num"><?= money($stats['draft_batches']) ?></div>
                </div>
                <div class="stat-icon"><i class="bi bi-hourglass-split"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="label">ارسال‌شده به مالی</div>
                    <div class="num"><?= money($stats['sent_to_finance']) ?></div>
                </div>
                <div class="stat-icon"><i class="bi bi-send-check"></i></div>
            </div>
        </div>
    </div>
    <div class="col-md-4 col-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="label">کاربران فعال</div>
                    <div class="num"><?= money($stats['users']) ?></div>
                </div>
                <div class="stat-icon"><i class="bi bi-person-badge"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════ ردیف ۲: دورهٔ فعال + در انتظار اقدام ═══════════ -->
<div class="row g-3 mt-1">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-calendar3 me-1"></i> دورهٔ فعال</span>
                <?php if ($activePeriod && \App\Auth::can('periods.manage')): ?>
                    <a href="/admin/settings#tab-periods" class="btn btn-sm btn-soft">مدیریت دوره‌ها</a>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?php if (!$activePeriod): ?>
                    <div class="text-center text-muted py-4">
                        <i class="bi bi-calendar-x" style="font-size:30px;"></i>
                        <div class="mt-2">دورهٔ فعالی تعریف نشده است؛ برای صدور معرفی‌نامه ابتدا یک دوره ایجاد کنید.</div>
                    </div>
                <?php else: ?>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
                        <div>
                            <div class="fw-bold" style="font-size:16px;"><?= e($activePeriod['title']) ?></div>
                            <div class="text-muted small mt-1">
                                <i class="bi bi-calendar-range me-1"></i>
                                <?= e(jdate($activePeriod['start_date'], 'Y/m/d')) ?>
                                تا
                                <?= e(jdate($activePeriod['end_date'], 'Y/m/d')) ?>
                                &nbsp;·&nbsp; نرخ هر نفر: <?= money($activePeriod['amount_per_person']) ?> ریال
                            </div>
                        </div>
                        <div class="text-end">
                            <div class="fw-bold" style="font-size:22px; color:var(--accent);">
                                <?= fa_digits($periodInfo['days_left'] ?? 0) ?>
                            </div>
                            <div class="text-muted small">روز باقی‌مانده</div>
                        </div>
                    </div>
                    <div class="progress progress-accent" style="height:8px;">
                        <div class="progress-bar" role="progressbar"
                             style="width: <?= (int) ($periodInfo['percent'] ?? 0) ?>%;"
                             aria-valuenow="<?= (int) ($periodInfo['percent'] ?? 0) ?>"
                             aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <div class="d-flex justify-content-between text-muted small mt-2">
                        <span><?= fa_digits($periodInfo['days_total'] ?? 0) ?> روز کل دوره</span>
                        <span><?= fa_digits($periodInfo['percent'] ?? 0) ?>٪ سپری‌شده</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-exclamation-circle me-1"></i> در انتظار اقدام</div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <a href="/reports/pending-finance"
                       class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span>
                            <i class="bi bi-cash-stack me-2 text-muted"></i>
                            مصرف‌های در انتظار ارسال به مالی
                        </span>
                        <span class="badge bg-light text-dark border">
                            <?= fa_digits($pendingFinance['count']) ?>
                        </span>
                    </a>
                    <a href="/finance/batches"
                       class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span>
                            <i class="bi bi-folder2-open me-2 text-muted"></i>
                            دسته‌های مالی پیش‌نویس
                        </span>
                        <span class="badge bg-light text-dark border">
                            <?= fa_digits($stats['draft_batches']) ?>
                        </span>
                    </a>
                    <a href="/reports/missing-letters"
                       class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                        <span>
                            <i class="bi bi-envelope-exclamation me-2 text-muted"></i>
                            نامه‌های بدون مصرف (دورهٔ فعال)
                        </span>
                        <span class="badge bg-light text-dark border">
                            <?= fa_digits($unusedLetters) ?>
                        </span>
                    </a>
                </div>
                <div class="p-3 text-muted small border-top">
                    مبلغ در انتظار ارسال:
                    <strong class="text-dark"><?= money($pendingFinance['amount']) ?></strong> ریال
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════ نمودارها ═══════════ -->
<div class="row g-3 mt-1">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-graph-up me-1"></i> نامه‌های صادرشده (۶ ماه)</div>
            <div class="card-body"><canvas id="chart-letters" height="200"></canvas></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-cash-coin me-1"></i> مبلغ مصرف تأییدشده (۶ ماه)</div>
            <div class="card-body"><canvas id="chart-amounts" height="200"></canvas></div>
        </div>
    </div>
    <div class="col-md-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-pie-chart me-1"></i> وضعیت دسته‌های مالی</div>
            <div class="card-body"><canvas id="chart-batches" height="200"></canvas></div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card">
            <div class="card-header"><i class="bi bi-shop me-1"></i> ۵ رستوران برتر (مبلغ)</div>
            <div class="card-body"><canvas id="chart-restaurants" height="200"></canvas></div>
        </div>
    </div>
</div>

<!-- ═══════════ آخرین معرفی‌نامه‌ها + دسترسی سریع ═══════════ -->
<div class="row g-3 mt-1">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history me-1"></i> آخرین معرفی‌نامه‌ها</span>
                <?php if (\App\Auth::can('letters.view')): ?>
                    <a href="/hr/letters" class="btn btn-sm btn-soft">مشاهدهٔ همه</a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>شماره نامه</th>
                                <th>کارمند</th>
                                <th>رستوران</th>
                                <th>مبلغ</th>
                                <th>وضعیت</th>
                                <th>تاریخ صدور</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentLetters)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        هنوز معرفی‌نامه‌ای صادر نشده است.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentLetters as $r): ?>
                                    <tr>
                                        <td>
                                            <?php if (\App\Auth::can('letters.view')): ?>
                                                <a href="/hr/letters/<?= (int) $r['id'] ?>" class="text-decoration-none">
                                                    <code><?= fa_digits($r['letter_number']) ?></code>
                                                </a>
                                            <?php else: ?>
                                                <code><?= fa_digits($r['letter_number']) ?></code>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e($r['employee_name_snapshot']) ?></td>
                                        <td class="text-muted"><?= e($r['restaurant_name'] ?? '—') ?></td>
                                        <td><?= money($r['total_amount_snapshot']) ?></td>
                                        <td>
                                            <span class="badge badge-status-<?= e($r['status']) ?>">
                                                <?= e($statusLabels[$r['status']] ?? $r['status']) ?>
                                            </span>
                                        </td>
                                        <td class="text-muted small"><?= e(jdate($r['issue_date'], 'Y/m/d')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-lightning-charge me-1"></i> دسترسی سریع</div>
            <div class="card-body d-flex flex-wrap gap-2">
                <?php if (\App\Auth::can('employees.view')): ?>
                    <a href="/admin/employees" class="btn btn-soft">
                        <i class="bi bi-people me-1"></i> کارکنان
                    </a>
                <?php endif; ?>
                <?php if (\App\Auth::can('letters.issue')): ?>
                    <a href="/hr/letters/create" class="btn btn-soft">
                        <i class="bi bi-file-earmark-plus me-1"></i> صدور نامه
                    </a>
                <?php endif; ?>
                <?php if (\App\Auth::can('consumptions.edit')): ?>
                    <a href="/hr/consumptions/create" class="btn btn-soft">
                        <i class="bi bi-receipt me-1"></i> ثبت استفاده
                    </a>
                <?php endif; ?>
                <?php if (\App\Auth::can('finance.create')): ?>
                    <a href="/finance/batches/preview" class="btn btn-soft">
                        <i class="bi bi-cash-coin me-1"></i> ساخت دسته مالی
                    </a>
                <?php endif; ?>
                <?php if (\App\Auth::can('reports.view')): ?>
                    <a href="/reports/letters" class="btn btn-soft">
                        <i class="bi bi-graph-up me-1"></i> گزارش‌ها
                    </a>
                <?php endif; ?>
                <?php if (\App\Auth::can('settings.edit')): ?>
                    <a href="/admin/settings" class="btn btn-soft">
                        <i class="bi bi-gear me-1"></i> تنظیمات
                    </a>
                <?php endif; ?>
                <?php if (\App\Auth::can('audit.view')): ?>
                    <a href="/admin/audit" class="btn btn-soft">
                        <i class="bi bi-journal-text me-1"></i> رویدادنگاری
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof Chart === 'undefined') {
        console.error('[Dashboard] Chart.js not loaded');
        document.querySelectorAll('canvas').forEach(function (c) {
            c.parentNode.innerHTML = '<div class="alert alert-warning small mb-0">کتابخانه‌ی Chart.js بارگذاری نشده است.</div>';
        });
        return;
    }

    var C = <?= json_encode($chartData, JSON_UNESCAPED_UNICODE) ?>;
    var fa = function (n) { return String(n).replace(/[0-9]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); };
    var faTicks = {
        ticks: { callback: function (v) { return fa(v); }, font: { family: 'Vazirmatn' } },
        grid: { color: '#f1f5f9' }
    };
    Chart.defaults.font.family = 'Vazirmatn, sans-serif';

    new Chart(document.getElementById('chart-letters'), {
        type: 'bar',
        data: {
            labels: C.letters_by_month.labels,
            datasets: [{ label: 'نامه‌ها', data: C.letters_by_month.values,
                backgroundColor: '#0e6e74', borderRadius: 6 }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: faTicks, x: { grid: { display: false } } }
        }
    });

    new Chart(document.getElementById('chart-amounts'), {
        type: 'line',
        data: {
            labels: C.amounts_by_month.labels,
            datasets: [{ label: 'مبلغ', data: C.amounts_by_month.values,
                borderColor: '#14808a', backgroundColor: 'rgba(20,128,138,0.10)',
                fill: true, tension: 0.3, pointRadius: 4 }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: function (c) {
                    return fa(Number(c.raw).toLocaleString('en-US')) + ' ریال';
                }}}
            },
            scales: {
                y: { ticks: { callback: function (v) { return fa((v/1000000).toFixed(1)) + 'M'; }, font: { family: 'Vazirmatn' } } },
                x: { grid: { display: false } }
            }
        }
    });

    new Chart(document.getElementById('chart-batches'), {
        type: 'doughnut',
        data: {
            labels: C.batches_by_status.labels,
            datasets: [{ data: C.batches_by_status.values,
                backgroundColor: ['#e8a13c', '#0e6e74', '#b3bcc7'],
                borderWidth: 2, borderColor: '#fff' }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom' },
                tooltip: { callbacks: { label: function (c) { return c.label + ': ' + fa(c.raw); } } }
            }
        }
    });

    new Chart(document.getElementById('chart-restaurants'), {
        type: 'bar',
        data: {
            labels: C.top_restaurants.labels,
            datasets: [{ label: 'مبلغ', data: C.top_restaurants.values,
                backgroundColor: ['#0e6e74','#2c8b91','#5aa5aa','#8cc2c6','#b9dadd'], borderRadius: 6 }]
        },
        options: {
            indexAxis: 'y', responsive: true,
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: function (c) {
                    return fa(Number(c.raw).toLocaleString('en-US')) + ' ریال';
                }}}
            },
            scales: {
                x: { ticks: { callback: function (v) { return fa((v/1000000).toFixed(1)) + 'M'; }, font: { family: 'Vazirmatn' } } },
                y: { ticks: { font: { family: 'Vazirmatn' } } }
            }
        }
    });
});
</script>
