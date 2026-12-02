<div class="d-flex justify-content-end mb-2">
    <a href="/reports/consumptions/export?<?= e(http_build_query($_GET)) ?>" class="btn btn-sm btn-outline-success">
        <i class="bi bi-download me-1"></i> خروجی CSV
    </a>
</div>
<div class="card">
    <div class="card-header"><i class="bi bi-bar-chart me-1"></i> گزارش استفاده‌ها</div>
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">همه وضعیت‌ها</option>
                    <option value="pending"   <?= ($filters['status'] ?? '') === 'pending'   ? 'selected' : '' ?>>در انتظار</option>
                    <option value="confirmed" <?= ($filters['status'] ?? '') === 'confirmed' ? 'selected' : '' ?>>تأیید</option>
                    <option value="rejected"  <?= ($filters['status'] ?? '') === 'rejected'  ? 'selected' : '' ?>>رد</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="restaurant_id" class="form-select form-select-sm">
                    <option value="">همه رستوران‌ها</option>
                    <?php foreach ($restaurants as $r): ?>
                        <option value="<?= (int) $r['id'] ?>" <?= ($filters['restaurantId'] ?? '') == $r['id'] ? 'selected' : '' ?>>
                            <?= e($r['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2"><input type="text" name="from" value="<?= e($filters['from'] ?? '') ?>" class="form-control form-control-sm" placeholder="از تاریخ"></div>
            <div class="col-md-2"><input type="text" name="to" value="<?= e($filters['to'] ?? '') ?>" class="form-control form-control-sm" placeholder="تا تاریخ"></div>
            <div class="col-md-2"><button class="btn btn-sm btn-dark w-100">فیلتر</button></div>
        </form>

        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th><?= sort_header('visit_date', 'تاریخ') ?></th>
                        <th>کارمند</th>
                        <th>رستوران</th>
                        <th><?= sort_header('amount_used', 'مبلغ') ?></th>
                        <th><?= sort_header('status', 'وضعیت') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($result['data'])): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">موردی یافت نشد.</td></tr>
                    <?php else: ?>
                        <?php foreach ($result['data'] as $r): ?>
                            <tr>
                                <td><?= jdate($r['visit_date']) ?></td>
                                <td><?= e(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?></td>
                                <td><?= e($r['restaurant_name'] ?? '—') ?></td>
                                <td><?= money($r['amount_used']) ?></td>
                                <td><?= e(['pending'=>'در انتظار','confirmed'=>'تأیید','rejected'=>'رد'][$r['status']] ?? $r['status']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php require __DIR__ . '/../layouts/partials/pagination.php'; ?>
    </div>
</div>