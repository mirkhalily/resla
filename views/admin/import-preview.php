<?php
$statusLabels = ['new'=>'جدید','update'=>'به‌روزرسانی','unchanged'=>'بدون تغییر','error'=>'خطا'];
$statusColors = ['new'=>'success','update'=>'warning','unchanged'=>'secondary','error'=>'danger'];
$importCount = $summary['new'] + $summary['update'];
?>

<div class="card">
    <div class="card-header d-flex justify-content-between">
        <span><i class="bi bi-clipboard-check me-1"></i> پیش‌نمایش ایمپورت</span>
        <span class="text-muted small"><?= e($originalName) ?></span>
    </div>
    <div class="card-body">

        <div class="row g-2 mb-4">
            <div class="col-6 col-md-2"><div class="p-3 text-center rounded" style="background:#f1f5f9;"><div class="small text-muted">کل</div><div class="fs-4 fw-bold"><?= fa_digits((int)$summary['total']) ?></div></div></div>
            <div class="col-6 col-md-2"><div class="p-3 text-center rounded" style="background:#dcfce7;"><div class="small text-success">جدید</div><div class="fs-4 fw-bold text-success"><?= fa_digits((int)$summary['new']) ?></div></div></div>
            <div class="col-6 col-md-2"><div class="p-3 text-center rounded" style="background:#fef3c7;"><div class="small text-warning-emphasis">به‌روزرسانی</div><div class="fs-4 fw-bold text-warning-emphasis"><?= fa_digits((int)$summary['update']) ?></div></div></div>
            <div class="col-6 col-md-2"><div class="p-3 text-center rounded" style="background:#e2e8f0;"><div class="small text-muted">بدون تغییر</div><div class="fs-4 fw-bold text-secondary"><?= fa_digits((int)$summary['unchanged']) ?></div></div></div>
            <div class="col-6 col-md-2"><div class="p-3 text-center rounded" style="background:#fee2e2;"><div class="small text-danger">خطا</div><div class="fs-4 fw-bold text-danger"><?= fa_digits((int)$summary['error']) ?></div></div></div>
        </div>

        <?php if ($importCount === 0): ?>
            <div class="alert alert-warning">
                <?php if ($summary['error'] > 0): ?>
                    همه‌ی ردیف‌ها دارای خطا هستند — جزئیات در ستون آخر.
                <?php else: ?>
                    همه‌ی ردیف‌ها بدون تغییر یا خطا هستند.
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info small">
                <strong><?= fa_digits((int)$summary['new']) ?></strong> ردیف جدید
                و <strong><?= fa_digits((int)$summary['update']) ?></strong> ردیف به‌روزرسانی.
            </div>
        <?php endif; ?>

        <div class="table-responsive" style="max-height:500px; overflow-y:auto;">
            <table class="table table-sm table-hover align-middle">
                <thead class="sticky-top" style="background:#f8fafc;">
                    <tr>
                        <th style="width:50px;">سطر</th>
                        <th style="width:110px;">وضعیت</th>
                        <th style="width:70px;">جنسیت</th>
                        <th>نام</th>
                        <th>کد ملی</th>
                        <th>کد پرسنلی</th>
                        <th>خانواده</th>
                        <th>جزئیات</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php $status = $row['status']; $color = $statusColors[$status] ?? 'secondary'; ?>
                    <tr>
                        <td class="text-muted small"><?= fa_digits((int)$row['line']) ?></td>
                        <td><span class="badge bg-<?= $color ?>"><?= e($statusLabels[$status]) ?></span></td>
                        <td class="small">
                            <?php if (($row['gender'] ?? null) === 'male'): ?>
                                <span class="badge bg-primary">مرد</span>
                            <?php elseif (($row['gender'] ?? null) === 'female'): ?>
                                <span class="badge" style="background:#ec4899;">زن</span>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="small"><?= e(trim($row['first_name'] . ' ' . $row['last_name'])) ?></td>
                        <td class="small text-muted"><?= fa_digits($row['national_id']) ?></td>
                        <td class="small"><code><?= fa_digits($row['personnel_code'] ?? '—') ?></code></td>
                        <td class="small"><?= fa_digits((int) $row['family_count']) ?></td>
                        <td class="small">
                            <?php if ($status === 'error'): ?>
                                <?php foreach ($row['errors'] as $err): ?>
                                    <div class="text-danger">✗ <?= e($err) ?></div>
                                <?php endforeach; ?>
                            <?php elseif ($status === 'update'): ?>
                                <?php foreach ($row['changes'] as $field => $chg): ?>
                                    <div class="mb-1">
                                        <strong><?= e($field) ?>:</strong>
                                        <span class="text-muted" style="text-decoration:line-through;">
                                            <?= e((string)($chg['old'] ?? '—')) ?>
                                        </span>
                                        <i class="bi bi-arrow-left small"></i>
                                        <span class="text-success fw-bold"><?= e((string)($chg['new'] ?? '—')) ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php elseif ($status === 'new'): ?>
                                <span class="text-success">✚ ایجاد</span>
                            <?php else: ?>
                                <span class="text-muted">مطابق است</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex gap-2 mt-4 pt-3 border-top">
            <?php if ($importCount > 0): ?>
                <form method="POST" action="/admin/import/confirm"
                      onsubmit="this.querySelector('button').disabled=true; this.querySelector('button').innerText='در حال ایمپورت...';">
                    <?= csrf_field() ?>
                    <input type="hidden" name="token" value="<?= e($token) ?>">
                    <button class="btn btn-success btn-lg">
                        <i class="bi bi-check2-circle me-1"></i>
                        تأیید و ایمپورت (<?= fa_digits($importCount) ?> رکورد)
                    </button>
                </form>
            <?php endif; ?>
            <a href="/admin/import" class="btn btn-outline-secondary btn-lg">
                <i class="bi bi-x-lg me-1"></i> انصراف
            </a>
        </div>
    </div>
</div>