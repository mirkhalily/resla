<?php
$activePeriod = $active;
?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-calendar-range me-1"></i> دوره‌ها</span>
        <a href="/admin/periods/create" class="btn btn-sm btn-primary">
            <i class="bi bi-plus-lg me-1"></i> افزودن دوره
        </a>
    </div>
    <div class="card-body">

        <?php if ($activePeriod): ?>
            <div class="alert alert-success d-flex align-items-center">
                <i class="bi bi-check-circle-fill me-2" style="font-size:20px;"></i>
                <div>
                    <strong>دوره‌ی فعال:</strong> <?= e($activePeriod['title']) ?>
                    <br>
                    <span class="small">
                        از <?= jdate($activePeriod['start_date']) ?>
                        تا <?= jdate($activePeriod['end_date']) ?>
                        &nbsp;|&nbsp;
                        نرخ هر نفر: <strong><?= money($activePeriod['amount_per_person']) ?> ریال</strong>
                    </span>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-warning d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill me-2" style="font-size:20px;"></i>
                <div>
                    <strong>هیچ دوره‌ی فعالی وجود ندارد.</strong>
                    <br>
                    <span class="small">تا زمانی که دوره‌ای در بازه‌ی امروز تعریف نشود، صدور نامه ممکن نیست.</span>
                </div>
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>عنوان</th>
                        <th>از تاریخ</th>
                        <th>تا تاریخ</th>
                        <th>نرخ هر نفر</th>
                        <th>وضعیت</th>
                        <th class="text-end">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($result['data'])): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">دوره‌ای تعریف نشده است.</td></tr>
                    <?php else: ?>
                        <?php foreach ($result['data'] as $p): ?>
                            <?php $status = $p['computed_status']; ?>
                            <tr>
                                <td><strong><?= e($p['title']) ?></strong></td>
                                <td><?= jdate($p['start_date']) ?></td>
                                <td><?= jdate($p['end_date']) ?></td>
                                <td><?= money($p['amount_per_person']) ?> ریال</td>
                                <td>
                                    <span class="badge bg-<?= \App\Models\Period::statusColor($status) ?>">
                                        <?= e(\App\Models\Period::statusLabel($status)) ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <a href="/admin/periods/<?= (int) $p['id'] ?>/edit"
                                       class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form method="POST" action="/admin/periods/<?= (int) $p['id'] ?>/delete"
                                          class="d-inline" onsubmit="return confirm('حذف شود؟')">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </form>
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