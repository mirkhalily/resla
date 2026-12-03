<div class="d-flex justify-content-end mb-2">
    <a href="/reports/letters/export?<?= e(http_build_query($_GET)) ?>" class="btn btn-sm btn-outline-success">
        <i class="bi bi-download me-1"></i> خروجی CSV
    </a>
</div>
<div class="card">
    <div class="card-header"><i class="bi bi-graph-up me-1"></i> گزارش نامه‌های صادرشده</div>
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-3"><input type="text" name="q" value="<?= e($filters['search']) ?>" class="form-control form-control-sm" placeholder="جستجو"></div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">همه</option>
                    <option value="issued"   <?= $filters['status'] === 'issued'   ? 'selected' : '' ?>>صادر شده</option>
                    <option value="printed"  <?= $filters['status'] === 'printed'  ? 'selected' : '' ?>>چاپ شده</option>
                    <option value="canceled" <?= $filters['status'] === 'canceled' ? 'selected' : '' ?>>ابطال شده</option>
                </select>
            </div>
            <div class="col-md-2"><input type="text" name="from" value="<?= e($filters['from']) ?>" class="form-control form-control-sm" placeholder="از تاریخ"></div>
            <div class="col-md-2"><input type="text" name="to" value="<?= e($filters['to']) ?>" class="form-control form-control-sm" placeholder="تا تاریخ"></div>
            <div class="col-md-2"><button class="btn btn-sm btn-dark w-100">فیلتر</button></div>
        </form>

        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th><?= sort_header('letter_number', 'شماره') ?></th>
                        <th><?= sort_header('employee_name_snapshot', 'کارمند') ?></th>
                        <th>رستوران</th>
                        <th><?= sort_header('issue_date', 'تاریخ') ?></th>
                        <th><?= sort_header('total_amount_snapshot', 'مبلغ') ?></th>
                        <th><?= sort_header('status', 'وضعیت') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($result['data'])): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">موردی یافت نشد.</td></tr>
                    <?php else: ?>
                        <?php foreach ($result['data'] as $r): ?>
                            <tr>
                                <td><code><?= fa_digits($r['letter_number']) ?></code></td>
                                <td><?= e($r['employee_name_snapshot']) ?></td>
                                <td><?= e($r['restaurant_name'] ?? '—') ?></td>
                                <td><?= jdate($r['issue_date']) ?></td>
                                <td><?= money($r['total_amount_snapshot']) ?></td>
                                <td><?= e(['issued'=>'صادر شده','printed'=>'چاپ شده','canceled'=>'ابطال شده'][$r['status']] ?? $r['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php require __DIR__ . '/../layouts/partials/pagination.php'; ?>
    </div>
</div>