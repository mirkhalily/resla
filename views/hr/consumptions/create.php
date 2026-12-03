<?php
$selected = $letter ?? null;
?>
<div class="card" style="max-width:800px;">
    <div class="card-header">
        <i class="bi bi-plus-circle me-1"></i> ثبت استفاده
    </div>
    <div class="card-body">

        <?php if (!$selected): ?>
            <div class="alert alert-info small">
                <i class="bi bi-info-circle me-1"></i>
                نامه‌ای را جستجو کنید که <strong>هنوز استفاده نشده</strong> باشد.
            </div>

            <div class="mb-3">
                <label class="form-label">جستجوی نامه (شماره، نام، کد ملی، کد پرسنلی)</label>
                <input type="text" id="letter-search" class="form-control"
                       placeholder="مثلاً ۱۴۰۴/۰۰۴۳ یا احمدی یا ۰۴۹۹" autofocus>
                <div class="form-text">حداقل ۲ کاراکتر وارد کنید.</div>
            </div>

            <div id="letter-results"></div>

        <?php else: ?>
            <div class="card mb-3" style="background:#f0fdf4; border:1px solid #bbf7d0;">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <i class="bi bi-file-earmark-check-fill text-success" style="font-size:20px;"></i>
                                <strong style="font-size:15px;">نامه شماره <?= fa_digits($selected['letter_number']) ?></strong>
                            </div>
                            <div class="small text-muted">
                                <strong><?= e($selected['employee_name_snapshot']) ?></strong>
                                &nbsp;|&nbsp;
                                کد ملی: <code><?= e(\App\NationalId::mask($selected['national_id_snapshot'])) ?></code>
                                &nbsp;|&nbsp;
                                کد پرسنلی: <code><?= fa_digits($selected['personnel_code_snapshot'] ?? '—') ?></code>
                            </div>
                            <div class="small text-muted mt-1">
                                رستوران: <strong><?= e($selected['restaurant_name'] ?? '—') ?></strong>
                                &nbsp;|&nbsp;
                                سقف مجاز: <strong><?= money($selected['total_amount_snapshot']) ?> ریال</strong>
                                &nbsp;|&nbsp;
                                تاریخ صدور: <?= jdate($selected['issue_date']) ?>
                            </div>
                        </div>
                        <a href="/hr/consumptions/create" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-arrow-repeat me-1"></i> تغییر نامه
                        </a>
                    </div>
                </div>
            </div>

            <form method="POST" action="/hr/consumptions">
                <?= csrf_field() ?>
                <input type="hidden" name="referral_letter_id" value="<?= (int) $selected['id'] ?>">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">تاریخ مراجعه (شمسی) <span class="text-danger">*</span></label>
                        <input type="text" name="visit_date" class="form-control datepicker"
                               value="<?= jdate(date('Y-m-d')) ?>" required
                               placeholder="۱۴۰۳/۰۵/۱۲">
                        <div class="form-text">با کلیک روی فیلد، تقویم باز می‌شود.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">مبلغ استفاده‌شده (ریال) <span class="text-danger">*</span></label>
                        <input type="number" name="amount_used" class="form-control"
                               min="0" max="<?= (int) $selected['total_amount_snapshot'] ?>"
                               value="<?= (int) $selected['total_amount_snapshot'] ?>" required>
                        <div class="form-text">حداکثر: <?= money($selected['total_amount_snapshot']) ?> ریال</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label">توضیحات</label>
                        <textarea name="note" rows="2" class="form-control"></textarea>
                    </div>
                </div>

                <div class="d-flex gap-2 mt-4">
                    <button class="btn btn-primary">
                        <i class="bi bi-check-circle me-1"></i> ثبت استفاده
                    </button>
                    <a href="/hr/consumptions" class="btn btn-outline-secondary">انصراف</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if (!$selected): ?>
<script>
(function () {
    var $input = document.getElementById('letter-search');
    var $results = document.getElementById('letter-results');
    var timer = null;
    if (!$input) return;

    $input.addEventListener('input', function () {
        clearTimeout(timer);
        var q = $input.value.trim();
        if (q.length < 2) { $results.innerHTML = ''; return; }
        $results.innerHTML = '<div class="text-center text-muted py-3"><div class="spinner-border spinner-border-sm"></div> در حال جستجو...</div>';
        timer = setTimeout(search, 350);
    });

    function search() {
        fetch('/hr/consumptions/search-unused?q=' + encodeURIComponent($input.value.trim()), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            $results.innerHTML = '';
            if (!res.items || !res.items.length) {
                $results.innerHTML = '<div class="alert alert-warning">نامه‌ی بدون مصرفی یافت نشد.</div>';
                return;
            }
            var html = '<div class="table-responsive"><table class="table table-sm table-hover">';
            html += '<thead style="background:#f8fafc;"><tr><th>شماره</th><th>کارمند</th><th>کد ملی</th><th>رستوران</th><th>سقف</th><th>تاریخ</th><th></th></tr></thead><tbody>';
            res.items.forEach(function (item) {
                html += '<tr>';
                html += '<td><code>' + faNum(item.letter_number) + '</code></td>';
                html += '<td>' + item.employee_name + '</td>';
                html += '<td class="small text-muted">' + faNum(item.national_id) + '</td>';
                html += '<td class="small">' + item.restaurant_name + '</td>';
                html += '<td class="small">' + numberFormat(item.total_amount) + ' ریال</td>';
                html += '<td class="small">' + faNum(item.issue_date) + '</td>';
                html += '<td><a href="/hr/consumptions/create?letter_id=' + item.id + '" class="btn btn-sm btn-primary">انتخاب</a></td>';
                html += '</tr>';
            });
            html += '</tbody></table></div>';
            $results.innerHTML = html;
        })
        .catch(function () {
            $results.innerHTML = '<div class="alert alert-danger">خطا در جستجو.</div>';
        });
    }

    function faNum(s) {
        return String(s == null ? '' : s).replace(/[0-9]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; });
    }

    function numberFormat(n) {
        return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ',')
            .replace(/[0-9]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; });
    }
})();
</script>
<?php endif; ?>