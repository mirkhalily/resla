<?php
$statusLabels = ['issued'=>'صادر شده','printed'=>'چاپ شده','canceled'=>'ابطال شده'];
$statusColors = ['issued'=>'primary','printed'=>'success','canceled'=>'secondary'];
$reprints = $reprints ?? [];
$canDelete = \App\Auth::can('letters.delete');
$hasConsumption = !empty($letter['has_consumption']);
?>
<div class="card" style="max-width:900px;">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>معرفی‌نامه <code><?= fa_digits($letter['letter_number']) ?></code></span>
        <span class="badge bg-<?= $statusColors[$letter['status']] ?? 'secondary' ?>">
            <?= e($statusLabels[$letter['status']] ?? $letter['status']) ?>
        </span>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6"><strong>کارمند:</strong> <?= e($letter['employee_name_snapshot']) ?></div>
            <div class="col-md-6"><strong>کد ملی:</strong> <?= e(\App\NationalId::mask($letter['national_id_snapshot'])) ?></div>
            <div class="col-md-6"><strong>رستوران:</strong> <?= e($letter['restaurant_name'] ?? '—') ?></div>
            <div class="col-md-6"><strong>تاریخ صدور:</strong> <?= jdate($letter['issue_date'], 'Y/m/d H:i') ?></div>
            <div class="col-md-6"><strong>تعداد خانواده:</strong> <?= fa_digits((int) $letter['family_count_snapshot']) ?></div>
            <div class="col-md-6"><strong>نرخ هر نفر:</strong> <?= money($letter['amount_per_person_snapshot']) ?> ریال</div>
            <div class="col-md-6"><strong>مبلغ کل:</strong> <?= money($letter['total_amount_snapshot']) ?> ریال</div>
            <div class="col-md-6"><strong>صادرکننده:</strong> <?= e($letter['issuer_name'] ?? $letter['issuer_username'] ?? '—') ?></div>
            <div class="col-md-6">
                <strong>استفاده:</strong>
                <?php if ($hasConsumption): ?>
                    <span class="badge bg-success">ثبت شده</span>
                <?php else: ?>
                    <span class="badge bg-secondary">ثبت نشده</span>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($letter['note'])): ?>
            <hr><p><strong>توضیحات:</strong> <?= e($letter['note']) ?></p>
        <?php endif; ?>

        <?php if (!empty($letter['cancel_reason'])): ?>
            <div class="alert alert-danger mt-3 mb-0">
                <strong>دلیل ابطال:</strong> <?= e($letter['cancel_reason']) ?>
                <br><small class="text-muted">در تاریخ <?= jdate($letter['canceled_at'], 'Y/m/d H:i') ?></small>
            </div>
        <?php endif; ?>

        <?php if (!empty($reprints)): ?>
            <hr>
            <h6 class="text-primary">
                <i class="bi bi-clock-history me-1"></i>
                تاریخچه‌ی چاپ (<?= fa_digits(count($reprints)) ?> بار)
            </h6>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead style="background:#f8fafc;">
                        <tr><th>#</th><th>تاریخ</th><th>کاربر</th><th>دلیل</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reprints as $i => $r): ?>
                            <tr>
                                <td><?= fa_digits($i + 1) ?></td>
                                <td class="small"><?= jdate($r['reprinted_at'], 'Y/m/d H:i') ?></td>
                                <td class="small"><?= e($r['user_name'] ?? $r['username'] ?? '—') ?></td>
                                <td class="small text-muted"><?= e($r['reason'] ?? '—') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <div class="card-footer d-flex gap-2 flex-wrap">
        <?php if (\App\Auth::can('letters.print')): ?>
            <a href="/hr/letters/<?= (int) $letter['id'] ?>/print" target="_blank" class="btn btn-primary btn-sm">
                <i class="bi bi-printer me-1"></i> چاپ
            </a>
        <?php endif; ?>

        <?php if (\App\Auth::can('letters.edit')): ?>
            <a href="/hr/letters/<?= (int) $letter['id'] ?>/admin-edit" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-pencil me-1"></i> ویرایش
            </a>
        <?php endif; ?>

        <a href="/hr/letters" class="btn btn-outline-secondary btn-sm">بازگشت</a>

        <?php if ($letter['status'] !== 'canceled' && \App\Auth::can('letters.edit')): ?>
            <form method="POST" action="/hr/letters/<?= (int) $letter['id'] ?>/cancel" class="d-flex gap-2"
                  onsubmit="return confirm('ابطال شود؟')">
                <?= csrf_field() ?>
                <input type="text" name="reason" class="form-control form-control-sm"
                       placeholder="دلیل ابطال" required style="width:200px;">
                <button class="btn btn-outline-warning btn-sm">
                    <i class="bi bi-x-circle me-1"></i> ابطال
                </button>
            </form>
        <?php endif; ?>

        <?php if ($canDelete): ?>
            <form method="POST" action="/hr/letters/<?= (int) $letter['id'] ?>/admin-delete"
                  class="ms-auto"
                  onsubmit="return confirm('⚠️ حذف کامل نامه + تمام وابستگی‌ها (مصرف‌ها، دسته‌های مالی مربوطه). این عمل بازگشت‌پذیر نیست. مطمئنید؟')">
                <?= csrf_field() ?>
                <button class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-trash me-1"></i> حذف کامل (ادمین)
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>