<div class="card">
    <div class="card-header d-flex justify-content-between">
        <span><i class="bi bi-file-earmark-text me-1"></i> معرفی‌نامه‌ها</span>
        <a href="/hr/search" class="btn btn-sm btn-primary">
            <i class="bi bi-plus-lg me-1"></i> صدور جدید
        </a>
    </div>
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-3">
                <input type="text" name="q" value="<?= e($filters['search']) ?>"
                       class="form-control form-control-sm" placeholder="شماره نامه، نام یا کد ملی">
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">همه وضعیت‌ها</option>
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
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>شماره</th><th>کارمند</th><th>رستوران</th>
                        <th>تاریخ</th><th>مبلغ</th><th>وضعیت</th><th>استفاده</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($result['data'])): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">نامه‌ای یافت نشد.</td></tr>
                    <?php else: ?>
                        <?php foreach ($result['data'] as $l): ?>
                            <tr>
                                <td><code><?= fa_digits($l['letter_number']) ?></code></td>
                                <td><?= e($l['employee_name_snapshot']) ?></td>
                                <td><?= e($l['restaurant_name'] ?? '—') ?></td>
                                <td><?= jdate($l['issue_date']) ?></td>
                                <td><?= money($l['total_amount_snapshot']) ?> ریال</td>
                                <td>
                                    <span class="badge badge-status-<?= e($l['status']) ?>">
                                        <?= e(['issued'=>'صادر شده','printed'=>'چاپ شده','canceled'=>'ابطال شده'][$l['status']] ?? $l['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($l['has_consumption']): ?>
                                        <span class="badge bg-success">ثبت شده</span>
                                    <?php elseif ($l['status'] !== 'canceled'): ?>
                                        <?php if (\App\Auth::can('consumptions.edit')): ?>
                                            <a href="/hr/consumptions/create?letter_id=<?= (int) $l['id'] ?>"
                                               class="btn btn-sm btn-outline-success">
                                                <i class="bi bi-plus-circle me-1"></i> ثبت استفاده
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <a href="/hr/letters/<?= (int) $l['id'] ?>"
									   class="btn btn-sm btn-outline-primary" title="مشاهده">
										<i class="bi bi-eye"></i>
									</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php require __DIR__ . '/../../layouts/partials/pagination.php'; ?>
    </div>
</div>