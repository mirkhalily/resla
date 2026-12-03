<?php
$u = \App\Auth::user();
$statusLabels = ['issued' => 'صادر شده', 'printed' => 'چاپ شده', 'canceled' => 'ابطال شده'];
?>

<!-- ═══════════ سربرگ جمع‌وجور ═══════════ -->
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
    <div class="d-flex align-items-center gap-2">
        <h6 class="mb-0 fw-bold">سلام، <?= e($u['full_name'] ?? $u['username']) ?></h6>
        <span class="text-muted small">
            <i class="bi bi-calendar3 me-1"></i><?= e(\App\JalaliDate::today('l Y/m/d')) ?>
        </span>
    </div>
    <?php if (\App\Auth::can('letters.issue')): ?>
        <a href="/hr/letters/create" class="btn btn-primary btn-sm">
            <i class="bi bi-file-earmark-plus me-1"></i> صدور معرفی‌نامه
        </a>
    <?php endif; ?>
</div>

<!-- ═══════════ کارت‌های مربعی آمار ═══════════ -->
<div class="row g-2">
    <?php
    $kpis = [
        ['label' => 'کارکنان فعال',      'value' => $stats['employees'],        'icon' => 'bi-people-fill',      'sub' => ''],
        ['label' => 'صادره در دوره',     'value' => $stats['letters_in_period'], 'icon' => 'bi-file-earmark-text-fill', 'sub' => $activePeriod['title'] ?? ''],
        ['label' => 'استفاده‌شده',        'value' => $stats['used_letters'],      'icon' => 'bi-receipt',          'sub' => ''],
        ['label' => 'دستهٔ پیش‌نویس',    'value' => $stats['draft_batches'],     'icon' => 'bi-hourglass-split',  'sub' => ''],
        ['label' => 'ارسال‌شده به مالی',  'value' => $stats['sent_to_finance'],   'icon' => 'bi-send-check',       'sub' => ''],
        ['label' => 'کاربران فعال',      'value' => $stats['users'],             'icon' => 'bi-person-badge',     'sub' => ''],
    ];
    foreach ($kpis as $k):
    ?>
    <div class="col-4 col-lg-2">
        <div class="stat-card stat-card--sq">
            <div class="stat-icon"><i class="bi <?= e($k['icon']) ?>"></i></div>
            <div class="num"><?= money($k['value']) ?></div>
            <div class="label"><?= e($k['label']) ?></div>
            <?php if ($k['sub'] !== ''): ?>
                <div class="sub" title="<?= e($k['sub']) ?>"><?= e(mb_strimwidth($k['sub'], 0, 18, '…')) ?></div>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ═══════════ دورهٔ فعال + در انتظار اقدام ═══════════ -->
<div class="row g-2 mt-0">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-calendar3 me-1"></i> دورهٔ فعال</span>
                <?php if ($activePeriod && \App\Auth::can('periods.manage')): ?>
                    <a href="/admin/settings#tab-periods" class="btn btn-sm btn-soft py-0">مدیریت دوره‌ها</a>
                <?php endif; ?>
            </div>
            <div class="card-body py-2">
                <?php if (!$activePeriod): ?>
                    <div class="text-muted small py-2 text-center">
                        <i class="bi bi-calendar-x me-1"></i>
                        دورهٔ فعالی تعریف نشده است؛ برای صدور معرفی‌نامه ابتدا یک دوره ایجاد کنید.
                    </div>
                <?php else: ?>
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <div class="small">
                            <span class="fw-bold" style="font-size:13px;"><?= e($activePeriod['title']) ?></span>
                            <span class="text-muted">
                                &nbsp;·&nbsp; <?= e(jdate($activePeriod['start_date'], 'Y/m/d')) ?>
                                تا <?= e(jdate($activePeriod['end_date'], 'Y/m/d')) ?>
                                &nbsp;·&nbsp; نرخ هر نفر: <?= money($activePeriod['amount_per_person']) ?> ریال
                            </span>
                        </div>
                        <div class="text-end">
                            <span class="fw-bold" style="font-size:18px; color:var(--accent);">
                                <?= fa_digits($periodInfo['days_left'] ?? 0) ?>
                            </span>
                            <span class="text-muted small"> روز باقی‌مانده</span>
                        </div>
                    </div>
                    <div class="progress progress-accent" style="height:6px;">
                        <div class="progress-bar" style="width: <?= (int) ($periodInfo['percent'] ?? 0) ?>%;"></div>
                    </div>
                    <div class="d-flex justify-content-between text-muted mt-1" style="font-size:10px;">
                        <span><?= fa_digits($periodInfo['days_total'] ?? 0) ?> روز کل دوره</span>
                        <span><?= fa_digits($periodInfo['percent'] ?? 0) ?>٪ سپری‌شده</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header py-2"><i class="bi bi-exclamation-circle me-1"></i> در انتظار اقدام</div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <a href="/reports/pending-finance" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2">
                        <span><i class="bi bi-cash-stack me-2 text-muted"></i> مصرف‌های در انتظار ارسال به مالی</span>
                        <span class="badge bg-light text-dark border"><?= fa_digits($pendingFinance['count']) ?></span>
                    </a>
                    <a href="/finance/batches" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2">
                        <span><i class="bi bi-folder2-open me-2 text-muted"></i> دسته‌های مالی پیش‌نویس</span>
                        <span class="badge bg-light text-dark border"><?= fa_digits($stats['draft_batches']) ?></span>
                    </a>
                    <a href="/reports/missing-letters" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2">
                        <span><i class="bi bi-envelope-exclamation me-2 text-muted"></i> نامه‌های بدون مصرف (دورهٔ فعال)</span>
                        <span class="badge bg-light text-dark border"><?= fa_digits($unusedLetters) ?></span>
                    </a>
                </div>
                <div class="px-3 py-2 text-muted small border-top">
                    مبلغ در انتظار ارسال:
                    <strong class="text-dark"><?= money($pendingFinance['amount']) ?></strong> ریال
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════ نمودارها (کوچک و زیبا) ═══════════ -->
<div class="row g-2 mt-0">
    <div class="col-6 col-xl-3">
        <div class="card">
            <div class="card-header py-2"><i class="bi bi-graph-up me-1"></i> صدور نامه (۶ ماه)</div>
            <div class="card-body p-2"><canvas id="chart-letters" style="height:165px;"></canvas></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card">
            <div class="card-header py-2"><i class="bi bi-cash-coin me-1"></i> مبلغ مصرف (۶ ماه)</div>
            <div class="card-body p-2"><canvas id="chart-amounts" style="height:165px;"></canvas></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card">
            <div class="card-header py-2"><i class="bi bi-pie-chart me-1"></i> وضعیت دسته‌های مالی</div>
            <div class="card-body p-2"><canvas id="chart-batches" style="height:165px;"></canvas></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="card">
            <div class="card-header py-2"><i class="bi bi-shop me-1"></i> رستوران‌ها — صادرشده / استفاده‌شده</div>
            <div class="card-body p-2"><canvas id="chart-restaurants" style="height:165px;"></canvas></div>
        </div>
    </div>
</div>

<!-- ═══════════ آخرین نامه‌ها + دسترسی سریع ═══════════ -->
<div class="row g-2 mt-0">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header py-2 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history me-1"></i> آخرین معرفی‌نامه‌ها</span>
                <?php if (\App\Auth::can('letters.view')): ?>
                    <a href="/hr/letters" class="btn btn-sm btn-soft py-0">مشاهدهٔ همه</a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead>
                            <tr>
                                <th>شماره نامه</th>
                                <th>کارمند</th>
                                <th>رستوران</th>
                                <th>مبلغ</th>
                                <th>وضعیت</th>
                                <th>تاریخ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentLetters)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">هنوز معرفی‌نامه‌ای صادر نشده است.</td>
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
            <div class="card-header py-2"><i class="bi bi-lightning-charge me-1"></i> دسترسی سریع</div>
            <div class="card-body d-flex flex-wrap gap-2 py-2">
                <?php if (\App\Auth::can('employees.view')): ?>
                    <a href="/admin/employees" class="btn btn-soft btn-sm"><i class="bi bi-people me-1"></i> کارکنان</a>
                <?php endif; ?>
                <?php if (\App\Auth::can('letters.issue')): ?>
                    <a href="/hr/letters/create" class="btn btn-soft btn-sm"><i class="bi bi-file-earmark-plus me-1"></i> صدور نامه</a>
                <?php endif; ?>
                <?php if (\App\Auth::can('consumptions.edit')): ?>
                    <a href="/hr/consumptions/create" class="btn btn-soft btn-sm"><i class="bi bi-receipt me-1"></i> ثبت استفاده</a>
                <?php endif; ?>
                <?php if (\App\Auth::can('finance.create')): ?>
                    <a href="/finance/batches/preview" class="btn btn-soft btn-sm"><i class="bi bi-cash-coin me-1"></i> ساخت دسته مالی</a>
                <?php endif; ?>
                <?php if (\App\Auth::can('reports.view')): ?>
                    <a href="/reports/letters" class="btn btn-soft btn-sm"><i class="bi bi-graph-up me-1"></i> گزارش‌ها</a>
                <?php endif; ?>
                <?php if (\App\Auth::can('settings.edit')): ?>
                    <a href="/admin/settings" class="btn btn-soft btn-sm"><i class="bi bi-gear me-1"></i> تنظیمات</a>
                <?php endif; ?>
                <?php if (\App\Auth::can('tools.manage')): ?>
                    <a href="/admin/tools" class="btn btn-soft btn-sm"><i class="bi bi-tools me-1"></i> ابزارها</a>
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
            c.parentNode.innerHTML = '<div class="alert alert-warning small mb-0">کتابخانهٔ Chart.js بارگذاری نشده است.</div>';
        });
        return;
    }

    var cd = <?= json_encode($chartData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;

    // ═══ زیباسازی سراسری نمودارها ═══
    var css = getComputedStyle(document.body);
    var accent = (css.getPropertyValue('--accent') || '#0e6e74').trim() || '#0e6e74';
    var accentSoft = 'rgba(14,110,116,0.12)';
    var amber = '#d97706';
    var amberSoft = 'rgba(217,119,6,0.12)';
    var gridColor = '#eef0f3';
    var muted = '#8b95a3';

    Chart.defaults.font.family = "'Vazirmatn', system-ui, sans-serif";
    Chart.defaults.font.size = 10;
    Chart.defaults.color = muted;

    var tooltipDefaults = {
        rtl: true,
        textDirection: 'rtl',
        backgroundColor: 'rgba(31,41,55,0.92)',
        titleFont: { size: 10 },
        bodyFont: { size: 10 },
        padding: 8,
        cornerRadius: 8,
        displayColors: true,
        boxWidth: 8,
        boxHeight: 8
    };

    function faNum(s) {
        return String(s == null ? '' : s).replace(/[0-9]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; });
    }

    function moneyShort(v) {
        v = Number(v) || 0;
        if (Math.abs(v) >= 1e9) return faNum((v / 1e9).toFixed(1)) + ' میلیارد';
        if (Math.abs(v) >= 1e6) return faNum((v / 1e6).toFixed(1)) + ' میلیون';
        if (Math.abs(v) >= 1e3) return faNum((v / 1e3).toFixed(0)) + ' هزار';
        return faNum(Math.round(v));
    }

    // ── نمودار ۱: صدور نامه (میله‌ای گرد) ──
    new Chart(document.getElementById('chart-letters'), {
        type: 'bar',
        data: {
            labels: cd.letters_by_month.labels,
            datasets: [{
                data: cd.letters_by_month.values,
                backgroundColor: accent,
                borderRadius: 6,
                maxBarThickness: 22
            }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: Object.assign({}, tooltipDefaults, {
                    callbacks: { label: function (c) { return ' ' + faNum(c.parsed.y); } }
                })
            },
            scales: {
                x: { grid: { display: false }, border: { display: false } },
                y: { grid: { color: gridColor }, border: { display: false }, ticks: { precision: 0, callback: function (v) { return faNum(v); } } }
            }
        }
    });

    // ── نمودار ۲: مبلغ مصرف (خطی با سطح) ──
    new Chart(document.getElementById('chart-amounts'), {
        type: 'line',
        data: {
            labels: cd.amounts_by_month.labels,
            datasets: [{
                data: cd.amounts_by_month.values,
                borderColor: amber,
                backgroundColor: amberSoft,
                fill: true,
                tension: 0.35,
                pointRadius: 2.5,
                pointBackgroundColor: amber,
                borderWidth: 2
            }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: Object.assign({}, tooltipDefaults, {
                    callbacks: { label: function (c) { return ' ' + moneyShort(c.parsed.y) + ' ریال'; } }
                })
            },
            scales: {
                x: { grid: { display: false }, border: { display: false } },
                y: { grid: { color: gridColor }, border: { display: false }, ticks: { callback: moneyShort } }
            }
        }
    });

    // ── نمودار ۳: وضعیت دسته‌های مالی (دونات) ──
    var batchColorMap = { 'پیش‌نویس': amber, 'ارسال شده': accent, 'ابطال': '#cbd5e1' };
    new Chart(document.getElementById('chart-batches'), {
        type: 'doughnut',
        data: {
            labels: cd.batches_by_status.labels,
            datasets: [{
                data: cd.batches_by_status.values,
                backgroundColor: cd.batches_by_status.labels.map(function (l) { return batchColorMap[l] || accent; }),
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            maintainAspectRatio: false,
            cutout: '64%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, boxHeight: 8, padding: 10, font: { size: 9 } }
                },
                tooltip: Object.assign({}, tooltipDefaults, {
                    callbacks: { label: function (c) { return ' ' + c.label + ': ' + faNum(c.parsed); } }
                })
            }
        }
    });

    // ── نمودار ۴: رستوران‌ها — صادرشده / استفاده‌شده (دو رنگ) ──
    new Chart(document.getElementById('chart-restaurants'), {
        type: 'bar',
        data: {
            labels: cd.restaurants.labels,
            datasets: [
                {
                    label: 'مبلغ صادر شده',
                    data: cd.restaurants.issued,
                    backgroundColor: accent,
                    borderRadius: 4,
                    maxBarThickness: 9
                },
                {
                    label: 'مبلغ استفاده شده',
                    data: cd.restaurants.used,
                    backgroundColor: amber,
                    borderRadius: 4,
                    maxBarThickness: 9
                }
            ]
        },
        options: {
            indexAxis: 'y',
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, boxHeight: 8, padding: 10, font: { size: 9 } }
                },
                tooltip: Object.assign({}, tooltipDefaults, {
                    callbacks: { label: function (c) { return ' ' + c.dataset.label + ': ' + moneyShort(c.parsed.x) + ' ریال'; } }
                })
            },
            scales: {
                x: { grid: { color: gridColor }, border: { display: false }, ticks: { callback: moneyShort } },
                y: { grid: { display: false }, border: { display: false }, ticks: { font: { size: 9 } } }
            }
        }
    });
});
</script>
