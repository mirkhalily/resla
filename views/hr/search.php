<div class="card" style="max-width:1000px;">
    <div class="card-header"><i class="bi bi-search me-1"></i> جستجوی کارمند</div>
    <div class="card-body">
        <div class="row g-2 mb-3">
            <div class="col-md-8">
                <input type="text" id="search-input" class="form-control"
                       placeholder="نام، کد ملی یا کد پرسنلی" autofocus>
            </div>
            <div class="col-md-4">
                <select id="search-filter" class="form-select">
                    <option value="all">همه</option>
                    <option value="issuable">قابل صدور نامه</option>
                    <option value="issued">نامه گرفته‌اند</option>
                </select>
            </div>
        </div>

        <div id="search-results">
            <div class="text-muted text-center py-5">
                <i class="bi bi-search" style="font-size:48px;"></i>
                <p class="mt-2">نتیجه‌ای برای نمایش وجود ندارد</p>
            </div>
        </div>
    </div>
</div>

<script>
    function faNum(s) {
        return String(s == null ? '' : s).replace(/[0-9]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; });
    }

(function () {
    var $input = document.getElementById('search-input');
    var $filter = document.getElementById('search-filter');
    var $results = document.getElementById('search-results');
    var timer = null;

    function doSearch() {
        clearTimeout(timer);
        var q = $input.value.trim();
        if (q.length < 2) {
            $results.innerHTML = '<div class="text-muted text-center py-5">حداقل ۲ کاراکتر وارد کنید.</div>';
            return;
        }
        $results.innerHTML = '<div class="text-center text-muted py-3"><div class="spinner-border spinner-border-sm"></div> در حال جستجو...</div>';
        timer = setTimeout(search, 400);
    }

    $input.addEventListener('input', doSearch);
    $filter.addEventListener('change', doSearch);

    function search() {
        var url = '/hr/search/query?q=' + encodeURIComponent($input.value.trim())
                + '&filter=' + encodeURIComponent($filter.value);
        fetch(url, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (res) {
            if (!res.items || !res.items.length) {
                $results.innerHTML = '<div class="alert alert-warning">نتیجه‌ای یافت نشد.</div>';
                return;
            }
            var html = '<div class="table-responsive"><table class="table table-hover"><thead><tr>';
            html += '<th>نام</th><th>کد ملی</th><th>کد پرسنلی</th><th>خانواده</th><th>وضعیت</th></tr></thead><tbody>';
            res.items.forEach(function (e) {
                var canIssue = e.can_issue;
                var cursor = canIssue ? 'pointer' : 'not-allowed';
                var cls = canIssue ? '' : 'style="opacity:0.7; background:#fef2f2;"';
                var badge = canIssue
                    ? '<span class="badge bg-success">قابل صدور</span>'
                    : '<span class="badge bg-danger">در بازه نامه گرفته</span>';
                var info = canIssue ? '' :
                    '<div class="small text-danger">آخرین نامه: ' + (e.last_issue ? faNum(e.last_issue) : '—') +
                    ' — شماره: ' + (e.last_number || '—') + '</div>';
                html += '<tr data-id="' + e.id + '" data-can="' + (canIssue ? '1' : '0') + '" '
                     + 'style="cursor:' + cursor + ';" ' + cls + '>';
                html += '<td>' + e.name + info + '</td>';
                html += '<td class="small text-muted">' + faNum(e.national_id) + '</td>';
                html += '<td class="small"><code>' + (e.personnel_code || '—') + '</code></td>';
                html += '<td>' + faNum(e.family_count) + '</td>';
                html += '<td>' + badge + '</td>';
                html += '</tr>';
            });
            html += '</tbody></table></div>';
            $results.innerHTML = html;

            $results.querySelectorAll('tr[data-id]').forEach(function (tr) {
                tr.addEventListener('click', function () {
                    if (tr.dataset.can === '1') {
                        window.location.href = '/hr/letters/create?employee_id=' + tr.dataset.id;
                    }
                });
            });
        })
        .catch(function () {
            $results.innerHTML = '<div class="alert alert-danger">خطا در جستجو.</div>';
        });
    }
})();
</script>