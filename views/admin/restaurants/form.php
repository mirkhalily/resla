<?php
$old = $_SESSION['_old'] ?? [];
unset($_SESSION['_old']);
$val = fn($k, $d = '') => e($old[$k] ?? $d);
$isEdit = $restaurant !== null;
$action = $isEdit ? '/admin/restaurants/' . (int) $restaurant['id'] : '/admin/restaurants';
?>
<div class="card" style="max-width:700px;">
    <div class="card-header"><?= $isEdit ? 'ویرایش رستوران' : 'افزودن رستوران' ?></div>
    <div class="card-body">
        <form method="POST" action="<?= $action ?>">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">نام <span class="text-danger">*</span></label>
                <input type="text" name="name" value="<?= $val('name', $restaurant['name'] ?? '') ?>" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">آدرس</label>
                <textarea name="address" rows="2" class="form-control"><?= $val('address', $restaurant['address'] ?? '') ?></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">تلفن</label>
                <input type="text" name="phone" value="<?= $val('phone', $restaurant['phone'] ?? '') ?>" class="form-control">
            </div>
            <div class="form-check mb-3">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" id="is_active" class="form-check-input"
                    <?= ($restaurant['is_active'] ?? true) ? 'checked' : '' ?>>
                <label for="is_active" class="form-check-label">فعال</label>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-primary">ذخیره</button>
                <a href="/admin/restaurants" class="btn btn-outline-secondary">انصراف</a>
            </div>
        </form>
    </div>
</div>