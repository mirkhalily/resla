<?php
$statusLabels = ['issued'=>'صادر شده','printed'=>'چاپ شده','canceled'=>'ابطال شده'];
$statusColors = ['issued'=>'primary','printed'=>'success','canceled'=>'secondary'];
$r = $restaurant;
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h6 class="mb-1">
            معرفی‌شده‌ها به <strong><?= e($r['name']) ?></strong>
        </h6>
        <div class="small text-muted">
            <?php if (!empty($r['phone'])): ?>تلفن: <?= e($r['phone']) ?> &nbsp;|&nbsp;<?php endif; ?>
            <?php if (!empty($r['address'])): ?>آدرس: <?= e($r['address']) ?><?php endif; ?>
        </div>
    </div>
    <a href="/admin/restaurants" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-right me-1"></i> بازگشت
    </a>
</div>

<div class="card">
    <div class="card-header">
        <i class="bi bi-person-lines-fill me-1"></i> افراد معرفی‌شده
        <span class="badge bg-secondary ms-1"><?= fa_digits($result['total']) ?></span>
    </div>
    <div class="card-body">
        <?php if (empty($result['data'])): ?>
            <div class="alert alert-info mb-0">
                <i class="bi bi-info-circle me-1"></i>
                هنوز هیچ فردی به این رستوران معرفی نشده است.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>شماره نامه</th>
                            <th>کارمند</th>
                            <th>کد ملی</th>
                            <th>کد پرسنلی</th>
                            <th>تعداد خانواده</th>
                            <th>مبلغ</th>
                            <th>تاریخ صدور</th>
                            <th>وضعیت</th>
                            <th class="text-end">عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($result['data'] as $l): ?>
                            <tr>
                                <td><code><?= fa_digits($l['letter_number']) ?></code></td>
                                <td><?= e($l['employee_name_snapshot']) ?></td>
                                <td class="small text-muted"><?= e(\App\NationalId::mask($l['national_id_snapshot'])) ?></td>
                                <td class="small"><code><?= fa_digits($l['personnel_code_snapshot'] ?? '—') ?></code></td>
                                <td><?= fa_digits((int) $l['family_count_snapshot']) ?></td>
                                <td><?= money($l['total_amount_snapshot']) ?> ریال</td>
                                <td class="small"><?= jdate($l['issue_date']) ?></td>
                                <td>
                                    <span class="badge bg-<?= $statusColors[$l['status']] ?? 'secondary' ?>">
                                        <?= e($statusLabels[$l['status']] ?? $l['status']) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="/hr/letters/<?= (int) $l['id'] ?>"
                                       class="btn btn-sm btn-outline-primary">مشاهده</a>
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