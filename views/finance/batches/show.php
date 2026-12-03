<?php
$statusLabels = ['draft'=>'پیش‌نویس','sent'=>'ارسال شده','canceled'=>'ابطال'];
$statusColors = ['draft'=>'warning','sent'=>'success','canceled'=>'secondary'];
$canEdit   = \App\Auth::can('finance.edit');
$canSend   = \App\Auth::can('finance.send');
$canDelete = \App\Auth::can('finance.delete');
$isAdmin   = \App\Auth::hasRole('admin');
?>
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>دسته مالی <code><?= fa_digits($batch['batch_number']) ?></code></span>
        <span class="badge bg-<?= $statusColors[$batch['status']] ?? 'secondary' ?>">
            <?= e($statusLabels[$batch['status']] ?? $batch['status']) ?>
        </span>
    </div>
    <div class="card-body">
        <div class="row g-3 mb-3">
            <div class="col-md-3"><strong>بازه:</strong><br><?= jdate($batch['period_from']) ?> — <?= jdate($batch['period_to']) ?></div>
            <div class="col-md-3"><strong>تعداد:</strong><br><?= fa_digits((int) $batch['item_count']) ?></div>
            <div class="col-md-3"><strong>جمع:</strong><br><?= money($batch['total_amount']) ?> ریال</div>
            <div class="col-md-3"><strong>تاریخ ایجاد:</strong><br><?= jdate($batch['exported_at'], 'Y/m/d H:i') ?></div>
        </div>

        <?php if ($batch['item_count'] > 0): ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>کد پرسنلی</th>
                            <th>نام کارمند</th>
                            <th>کد ملی</th>
                            <th>رستوران</th>
                            <th>مبلغ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($batch['items'] as $i => $item): ?>
                            <tr>
                                <td><?= fa_digits($i + 1) ?></td>
                                <td><code><?= fa_digits($item['personnel_code_snapshot'] ?? '—') ?></code></td>
                                <td><?= e($item['employee_name_snapshot']) ?></td>
                                <td><?= e(\App\NationalId::mask($item['national_id_snapshot'])) ?></td>
                                <td><?= e($item['restaurant_name_snapshot']) ?></td>
                                <td><?= money($item['amount_snapshot']) ?> ریال</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-secondary small">
                <i class="bi bi-info-circle me-1"></i>
                این دسته هیچ رکوردی ندارد.
            </div>
        <?php endif; ?>
    </div>
    <div class="card-footer d-flex gap-2 flex-wrap">
        <a href="/finance/batches/<?= (int) $batch['id'] ?>/export" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i> CSV
        </a>

        <?php if ($batch['status'] === 'draft'): ?>
            <?php if ($canEdit): ?>
                <a href="/finance/batches/<?= (int) $batch['id'] ?>/edit" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-pencil me-1"></i> ویرایش
                </a>
            <?php endif; ?>
            <?php if ($canSend): ?>
                <form method="POST" action="/finance/batches/<?= (int) $batch['id'] ?>/send"
                      onsubmit="return confirm('بعد از ارسال، رکوردها هرگز در دسته‌ی دیگری نخواهند بود. مطمئنید؟')">
                    <?= csrf_field() ?>
                    <button class="btn btn-success btn-sm">
                        <i class="bi bi-send me-1"></i> ارسال به مالی
                    </button>
                </form>
            <?php endif; ?>
            <?php if ($canDelete): ?>
                <form method="POST" action="/finance/batches/<?= (int) $batch['id'] ?>/cancel"
                      onsubmit="return confirm('ابطال شود؟')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="reason" value="ابطال دستی">
                    <button class="btn btn-outline-warning btn-sm">
                        <i class="bi bi-x-circle me-1"></i> ابطال
                    </button>
                </form>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($batch['status'] === 'sent'): ?>
            <span class="badge bg-success">
                ارسال شده در <?= jdate($batch['sent_to_finance_at'], 'Y/m/d H:i') ?>
            </span>
        <?php endif; ?>

        <?php if ($canDelete && ($batch['status'] === 'draft' || $isAdmin)): ?>
            <form method="POST" action="/finance/batches/<?= (int) $batch['id'] ?>/delete"
                  class="ms-auto"
                  onsubmit="return confirm('⚠️ حذف این دسته برای همیشه. مطمئنید؟')">
                <?= csrf_field() ?>
                <button class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-trash me-1"></i> حذف<?= $isAdmin && $batch['status'] !== 'draft' ? ' (ادمین)' : '' ?>
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>