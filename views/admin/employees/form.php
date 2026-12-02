<?php
$old = $_SESSION['_old'] ?? [];
unset($_SESSION['_old']);
$val = fn($k, $d = '') => e($old[$k] ?? $d);
$isEdit = $employee !== null;
$action = $isEdit ? '/admin/employees/' . (int) $employee['id'] : '/admin/employees';

$currentGender = $old['gender'] ?? ($employee['gender'] ?? '');
?>

<div class="card" style="max-width:900px;">
    <div class="card-header"><?= $isEdit ? 'ویرایش کارمند' : 'افزودن کارمند' ?></div>
    <div class="card-body">
        <form method="POST" action="<?= $action ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">کد پرسنلی</label>
                    <input type="text" name="personnel_code"
                           value="<?= $val('personnel_code', $employee['personnel_code'] ?? '') ?>"
                           class="form-control" placeholder="مثلاً ۱۰۲۳۴">
                </div>
                <div class="col-md-4">
                    <label class="form-label">جنسیت <span class="text-danger">*</span></label>
                    <select name="gender" class="form-select" required>
                        <option value="">— انتخاب —</option>
                        <option value="male"   <?= $currentGender === 'male'   ? 'selected' : '' ?>>مرد</option>
                        <option value="female" <?= $currentGender === 'female' ? 'selected' : '' ?>>زن</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">کد ملی <span class="text-danger">*</span></label>
                    <input type="text" name="national_id" maxlength="10"
                           value="<?= $val('national_id', $employee['national_id'] ?? '') ?>"
                           class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">نام <span class="text-danger">*</span></label>
                    <input type="text" name="first_name"
                           value="<?= $val('first_name', $employee['first_name'] ?? '') ?>"
                           class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">نام خانوادگی <span class="text-danger">*</span></label>
                    <input type="text" name="last_name"
                           value="<?= $val('last_name', $employee['last_name'] ?? '') ?>"
                           class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">مجموع خانوار <span class="text-danger">*</span></label>
                    <input type="number" name="family_count" min="1" max="30"
                           value="<?= $val('family_count', $employee['family_count'] ?? 1) ?>"
                           class="form-control" required>
                    <div class="form-text">حداقل ۱ نفر</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">تلفن همراه</label>
                    <input type="text" name="phone" value="<?= $val('phone', $employee['phone'] ?? '') ?>"
                           class="form-control" placeholder="۰۹xxxxxxxxx">
                </div>
                <div class="col-md-4">
                    <label class="form-label">محل خدمت</label>
                    <input type="text" name="workplace"
                           value="<?= $val('workplace', $employee['workplace'] ?? '') ?>"
                           class="form-control" placeholder="مثلاً: دانشکده فنی">
                </div>
                <div class="col-md-6">
                    <label class="form-label">نوع همکاری</label>
                    <input type="text" name="cooperation_type"
                           value="<?= $val('cooperation_type', $employee['cooperation_type'] ?? '') ?>"
                           class="form-control" placeholder="مثلاً: رسمی، پیمانی، قراردادی">
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <div class="form-check">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" id="is_active" class="form-check-input"
                            <?= ($old['is_active'] ?? ($employee['is_active'] ?? true)) ? 'checked' : '' ?>>
                        <label for="is_active" class="form-check-label">فعال</label>
                    </div>
                </div>
            </div>
            <div class="mt-4 d-flex gap-2">
                <button class="btn btn-primary">ذخیره</button>
                <a href="/admin/employees" class="btn btn-outline-secondary">انصراف</a>
            </div>
        </form>
    </div>
</div>