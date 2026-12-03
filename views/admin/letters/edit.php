<?php
$l = $letter;
$hasConsumption = !empty($l['has_consumption']);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="mb-0">
        <i class="bi bi-pencil me-1"></i>
        ویرایش نامه <code><?= fa_digits($l['letter_number']) ?></code>
    </h6>
    <a href="/hr/letters/<?= (int) $l['id'] ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-right me-1"></i> بازگشت
    </a>
</div>

<div class="card" style="max-width:800px;">
    <div class="card-body">

        <!-- ═══════ اطلاعات قفل‌شده ═══════ -->
        <div class="alert alert-secondary small">
            <i class="bi bi-lock-fill me-1"></i>
            <strong>اطلاعات ثابت (snapshot):</strong>
            این اطلاعات در زمان صدور نامه ثبت شده‌اند و قابل تغییر نیستند.
            <div class="row g-2 mt-2">
                <div class="col-md-6"><strong>کارمند:</strong> <?= e($l['employee_name_snapshot']) ?></div>
                <div class="col-md-6"><strong>کد ملی:</strong> <?= e(\App\NationalId::mask($l['national_id_snapshot'])) ?></div>
                <div class="col-md-6"><strong>تعداد خانواده:</strong> <?= fa_digits((int) $l['family_count_snapshot']) ?></div>
                <div class="col-md-6"><strong>مبلغ کل:</strong> <?= money($l['total_amount_snapshot']) ?> ریال</div>
                <div class="col-md-6"><strong>تاریخ صدور:</strong> <?= jdate($l['issue_date'], 'Y/m/d H:i') ?></div>
                <div class="col-md-6">
                    <strong>استفاده:</strong>
                    <?php if ($hasConsumption): ?>
                        <span class="badge bg-success">ثبت شده</span>
                    <?php else: ?>
                        <span class="badge bg-secondary">ثبت نشده</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ═══════ فرم ویرایش ═══════ -->
        <form method="POST" action="/hr/letters/<?= (int) $l['id'] ?>/admin-edit">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label">رستوران</label>
                <?php if ($hasConsumption): ?>
                    <input type="text" class="form-control" value="<?= e($l['restaurant_name'] ?? '—') ?>" readonly disabled>
                    <div class="form-text text-warning">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        تغییر رستوران ممکن نیست (استفاده ثبت شده)
                    </div>
                <?php else: ?>
                    <select name="restaurant_id" class="form-select">
                        <?php foreach ($restaurants as $r): ?>
                            <option value="<?= (int) $r['id'] ?>"
                                <?= (int) $r['id'] === (int) $l['restaurant_id'] ? 'selected' : '' ?>>
                                <?= e($r['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label class="form-label">توضیحات</label>
                <textarea name="note" rows="3" class="form-control"><?= e($l['note'] ?? '') ?></textarea>
            </div>

            <div class="d-flex gap-2 mt-4 pt-3 border-top">
                <button class="btn btn-primary">
                    <i class="bi bi-check-circle me-1"></i> ذخیره تغییرات
                </button>
                <a href="/hr/letters/<?= (int) $l['id'] ?>" class="btn btn-outline-secondary">انصراف</a>
            </div>
        </form>

        <!-- ═══════ حذف (خارج از فرم اصلی) ═══════ -->
        <?php if (!$hasConsumption && \App\Auth::can('letters.delete')): ?>
            <div class="mt-4 pt-3 border-top">
                <form method="POST" action="/hr/letters/<?= (int) $l['id'] ?>/admin-delete"
                      onsubmit="return confirm('آیا مطمئنید این نامه برای همیشه حذف شود؟')">
                    <?= csrf_field() ?>
                    <button class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-trash me-1"></i> حذف نامه
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>