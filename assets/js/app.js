/* eslint-disable */
$(function () {
    // ---------- Sidebar toggle (mobile) ----------
    $(document).on('click', '.sidebar-toggle', function () {
        if (window.innerWidth <= 768) {
            // موبایل: کشویی
            $('.sidebar').toggleClass('open');
        } else {
            // دسکتاپ: جمع‌شدن منو به حالت آیکونی (با ذخیره در localStorage)
            $('html').toggleClass('sidebar-collapsed');
            try {
                localStorage.setItem('resla-sidebar', $('html').hasClass('sidebar-collapsed') ? '1' : '0');
            } catch (e) { }
        }
    });

    // ---------- AJAX setup ----------
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            'X-Requested-With': 'XMLHttpRequest'
        }
    });

    // ---------- Search input (HR) ----------
    const $searchInput = $('#search-input');
    const $searchResults = $('#search-results');

    if ($searchInput.length && window.SEARCH_URL) {
        let searchTimer = null;

        $searchInput.on('input', function () {
            clearTimeout(searchTimer);
            const q = $(this).val().trim();

            if (q.length < 2) {
                $searchResults.html(
                    '<div class="text-muted text-center py-5">حداقل ۲ کاراکتر وارد کنید.</div>'
                );
                return;
            }

            $searchResults.html(
                '<div class="text-center text-muted py-3">' +
                '<div class="spinner-border spinner-border-sm"></div> در حال جستجو...</div>'
            );

            searchTimer = setTimeout(() => doSearch(q), 400);
        });

        function doSearch(q) {
            $.getJSON(window.SEARCH_URL, { q: q })
                .done(function (res) {
                    renderSearchResults(res.items || []);
                })
                .fail(function (xhr) {
                    const msg = xhr.responseJSON?.error || 'خطا در جستجو.';
                    $searchResults.html('<div class="alert alert-danger">' + msg + '</div>');
                });
        }

        function renderSearchResults(items) {
            if (!items.length) {
                $searchResults.html('<div class="alert alert-warning">نتیجه‌ای یافت نشد.</div>');
                return;
            }

            let html = '<div class="table-responsive"><table class="table table-hover">' +
                       '<thead><tr><th>نام</th><th>کد ملی</th><th>خانواده</th><th>واحد</th>' +
                       '<th>وضعیت</th><th></th></tr></thead><tbody>';

            items.forEach(function (e) {
                const badge = e.can_issue
                    ? '<span class="badge bg-success">قابل صدور</span>'
                    : '<span class="badge bg-danger">در بازه اخیر نامه گرفته</span>';

                const info = e.can_issue
                    ? ''
                    : '<div class="small text-danger">آخرین نامه: ' +
                      (e.last_issue || '—') + ' — شماره: ' + (e.last_number || '—') + '</div>';

                const btn = e.can_issue
                    ? '<a href="/hr/letters/create?employee_id=' + e.id +
                      '" class="btn btn-sm btn-primary">انتخاب</a>'
                    : '<button class="btn btn-sm btn-outline-secondary" disabled>غیرمجاز</button>';

                html += '<tr>' +
                        '<td>' + escapeHtml(e.name) + info + '</td>' +
                        '<td>' + escapeHtml(e.national_id) + '</td>' +
                        '<td>' + e.family_count + '</td>' +
                        '<td>' + escapeHtml(e.department || '—') + '</td>' +
                        '<td>' + badge + '</td>' +
                        '<td>' + btn + '</td>' +
                        '</tr>';
            });

            html += '</tbody></table></div>';
            $searchResults.html(html);
        }
    }

    // ---------- Employee search inside letter creation ----------
    const $empSearch = $('#emp-search');
    const $empResults = $('#emp-results');

    if ($empSearch.length && window.SEARCH_URL && window.LETTER_CREATE_MODE) {
        let empTimer = null;

        $empSearch.on('input', function () {
            clearTimeout(empTimer);
            const q = $(this).val().trim();

            if (q.length < 2) {
                $empResults.empty();
                return;
            }

            empTimer = setTimeout(function () {
                $.getJSON(window.SEARCH_URL, { q: q }).done(function (res) {
                    $empResults.empty();

                    if (!res.items.length) {
                        $empResults.append('<div class="text-muted small p-2">نتیجه‌ای یافت نشد.</div>');
                        return;
                    }

                    res.items.forEach(function (e) {
                        const disabled = !e.can_issue;
                        const cls = disabled ? 'text-danger' : '';
                        const info = disabled
                            ? ' <small class="text-danger">(آخرین نامه: ' + (e.last_issue || '—') + ')</small>'
                            : '';

                        const $item = $(
                            '<button type="button" class="list-group-item list-group-item-action ' +
                            'd-flex justify-content-between ' + cls + '"' + (disabled ? ' disabled' : '') + '>' +
                            '<span>' + escapeHtml(e.name) + ' — <small>' + escapeHtml(e.national_id) + '</small>' +
                            info + '</span>' +
                            '<span class="badge ' + (e.can_issue ? 'bg-success' : 'bg-danger') + '">' +
                            (e.can_issue ? 'قابل صدور' : 'غیرمجاز') + '</span>' +
                            '</button>'
                        );

                        $item.on('click', function () {
                            $('#employee_id').val(e.id);
                            $empSearch.val(e.name);
                            $empResults.empty();
                        });

                        $empResults.append($item);
                    });
                });
            }, 400);
        });
    }

    // ---------- Confirm delete ----------
    $(document).on('click', 'form[data-confirm]', function (ev) {
        if (!confirm($(this).data('confirm'))) {
            ev.preventDefault();
        }
    });

    // ---------- Helper ----------
    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }
});