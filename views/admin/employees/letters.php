<?php
$statusLabels = ['issued'=>'صادر شده','printed'=>'چاپ شده','canceled'=>'ابطال شده'];
$statusColors = ['issued'=>'primary','printed'=>'success','canceled'=>'secondary'];

$batchLabels = ['draft'=>'پیش‌نویس','sent'=>'ارسال شده','canceled'=>'ابطال'];
$batchColors = ['draft'=>'warning','sent'=>'success','canceled'=>'secondary'];

$emp = $employee;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h6 class="mb-1">سابقه‌ی <strong><?= e($emp['first_name'] . ' ' . $emp['last_name']) ?></strong></h6>
        <div class="small text-muted">
            کد ملی: <?= e(\App\NationalId::mask($emp['national_id'])) ?>
            &nbsp;|&nbsp;
            کد پرسنلی: <code><?= fa_digits($emp['personnel_code'] ?? '—') ?></code>
            &nbsp;|&nbsp;
            مجموع خانوار: <?= fa_digits((int) $emp['family_count']) ?> نفر
        </div>
    </div>
    <a href="/admin/employees" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-right me-1"></i> بازگشت
    </a>
</div>

<div class="card">
    <div class="card-header">
        <i class="bi bi-file-earmark-text me-1"></i> نامه‌ها
        <span class="badge bg-secondary ms-1"><?= fa_digits($result['total']) ?></span>
    </div>
    <div class="card-body">
        <?php if (empty($result['data'])): ?>
            <div class="alert alert-info mb-0">هنوز نامه‌ای صادر نشده است.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>شماره</th>
                            <th>رستوران</th>
                            <th>تاریخ صدور</th>
                            <th>مبلغ</th>
                            <th>وضعیت نامه</th>
                            <th>استفاده</th>
                            <th>ارسال به مالی</th>
                            <th class="text-end">عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($result['data'] as $l): ?>
                            <tr>
                                <td><code><?= fa_digits($l['letter_number']) ?></code></td>
                                <td><?= e($l['restaurant_name'] ?? '—') ?></td>
                                <td><?= jdate($l['issue_date']) ?></td>
                                <td><?= money($l['total_amount_snapshot']) ?> ریال</td>
                                <td>
                                    <span class="badge bg-<?= $statusColors[$l['status']] ?? 'secondary' ?>">
                                        <?= e($statusLabels[$l['status']] ?? $l['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($l['has_consumption']): ?>
                                        <span class="badge bg-success">ثبت شده</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">ثبت نشده</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($l['batch_id'])): ?>
                                        <div class="small">
                                            <?php if (\App\Auth::can('finance.view')): ?>
                                                <a href="/finance/batches/<?= (int) $l['batch_id'] ?>"
                                                   class="text-decoration-none">
                                                    <code><?= fa_digits($l['batch_number']) ?></code>
                                                </a>
                                            <?php else: ?>
                                                <code><?= fa_digits($l['batch_number']) ?></code>
                                            <?php endif; ?>
                                        </div>
                                        <div class="small text-muted">
                                            <span class="badge bg-<?= $batchColors[$l['batch_status']] ?? 'secondary' ?>">
                                                <?= e($batchLabels[$l['batch_status']] ?? $l['batch_status']) ?>
                                            </span>
                                            <?php if (!empty($l['sent_to_finance_at'])): ?>
                                                — <?= jdate($l['sent_to_finance_at'], 'Y/m/d H:i') ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php if (\App\Auth::can('letters.view')): ?>
                                        <a href="/hr/letters/<?= (int) $l['id'] ?>"
                                           class="btn btn-sm btn-outline-primary">مشاهده</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php require __DIR__ . '/../../layouts/partials/pagination.php'; ?>
        <?php endif; ?>
    </div>
</div>