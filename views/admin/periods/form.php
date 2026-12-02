<?php
$old = $_SESSION['_old'] ?? [];
unset($_SESSION['_old']);
$isEdit = $period !== null;
$action = $isEdit ? '/admin/periods/' . (int) $period['id'] : '/admin/periods';

$valStart = $old['start_date'] ?? ($isEdit ? jdate($period['start_date']) : '');
$valEnd   = $old['end_date']   ?? ($isEdit ? jdate($period['end_date'])   : '');
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="mb-0">
        <i class="bi bi-calendar-range me-1"></i>
        <?= $isEdit ? 'ویرایش دوره' : 'افزودن دوره' ?>
    </h6>
    <a href="/admin/settings#tab-periods" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-right me-1"></i> بازگشت به تنظیمات
    </a>
</div>

<div class="card" style="max-width:700px;">
    <div class="card-body">
        <div class="alert alert-info small">
            <i class="bi bi-info-circle me-1"></i>
            دوره‌ای که امروز بین <strong>تاریخ شروع</strong> و <strong>تاریخ پایان</strong> آن باشد، <strong>فعال</strong> است.
            بعد از تاریخ پایان، خودکار غیرفعال می‌شود.
        </div>

        <form method="POST" action="<?= $action ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">عنوان دوره <span class="text-danger">*</span></label>
                    <input type="text" name="title"
                           value="<?= e($old['title'] ?? $period['title'] ?? '') ?>"
                           class="form-control" required placeholder="مثلاً: نیمه اول ۱۴۰۳">
                </div>
                <div class="col-md-6">
                    <label class="form-label">نرخ هر نفر (ریال) <span class="text-danger">*</span></label>
                    <input type="number" name="amount_per_person" min="0"
                           value="<?= e($old['amount_per_person'] ?? $period['amount_per_person'] ?? 0) ?>"
                           class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">تاریخ شروع <span class="text-danger">*</span></label>
                    <input type="text" name="start_date" value="<?= e($valStart) ?>"
                           class="form-control datepicker" required placeholder="۱۴۰۳/۰۱/۰۱">
                </div>
                <div class="col-md-6">
                    <label class="form-label">تاریخ پایان <span class="text-danger">*</span></label>
                    <input type="text" name="end_date" value="<?= e($valEnd) ?>"
                           class="form-control datepicker" required placeholder="۱۴۰۳/۰۶/۳۱">
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input type="hidden" name="is_enabled" value="0">
                        <input type="checkbox" name="is_enabled" value="1" id="is_enabled"
                               class="form-check-input"
                            <?= ($old['is_enabled'] ?? ($isEdit ? $period['is_enabled'] : true)) ? 'checked' : '' ?>>
                        <label for="is_enabled" class="form-check-label">فعال</label>
                    </div>
                    <div class="form-text">
                        اگر تیک نخورده باشد، دوره حتی در بازه‌ی زمانی هم در نظر گرفته نمی‌شود.
                    </div>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2 pt-3 border-top">
                <button class="btn btn-primary">
                    <i class="bi bi-check-circle me-1"></i> ذخیره
                </button>
                <a href="/admin/settings#tab-periods" class="btn btn-outline-secondary">انصراف</a>
            </div>
        </form>
    </div>
</div>