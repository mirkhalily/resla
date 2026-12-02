<?php
$u = \App\Auth::user();
?>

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

<!-- ═══════════ دسترسی سریع ═══════════ -->
<div class="row g-3 mt-1">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-lightning-charge-fill me-1 text-warning"></i> دسترسی سریع
            </div>
            <div class="card-body d-flex flex-wrap gap-2">
                <?php if (\App\Auth::can('employees.view')): ?>
                    <a href="/admin/employees" class="btn btn-soft">
                        <i class="bi bi-people me-1"></i> کارکنان
                    </a>
                <?php endif; ?>
                <?php if (\App\Auth::can('letters.issue')): ?>
                    <a href="/admin/employees" class="btn btn-soft">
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
                <?php if ($u['role'] === 'admin'): ?>
                    <a href="/admin/settings" class="btn btn-soft">
                        <i class="bi bi-gear me-1"></i> تنظیمات
                    </a>
                    <a href="/admin/audit" class="btn btn-soft">
                        <i class="bi bi-journal-text me-1"></i> رویدادنگاری
                    </a>
                <?php endif; ?>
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