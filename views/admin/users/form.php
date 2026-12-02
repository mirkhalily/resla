<?php
$old = $_SESSION['_old'] ?? [];
unset($_SESSION['_old']);
$isEdit = $user !== null;
$action = $isEdit ? '/admin/users/' . (int) $user['id'] : '/admin/users';

$currentExtraPerms = [];
if ($isEdit && !empty($user['permissions'])) {
    $raw = $user['permissions'];
    if (is_string($raw)) {
        $currentExtraPerms = json_decode($raw, true) ?: [];
    } elseif (is_array($raw)) {
        $currentExtraPerms = $raw;
    }
}
if (!empty($old['permissions']) && is_array($old['permissions'])) {
    $currentExtraPerms = $old['permissions'];
}

$currentRole = $old['role'] ?? ($user['role'] ?? '');

// ═══════ گروه‌بندی مجوزها ═══════
$groups = [
    'کارکنان'    => ['employees.view','employees.edit','employees.import'],
    'رستوران‌ها' => ['restaurants.view','restaurants.manage','restaurants.import'],
    'نامه‌ها'    => ['letters.view','letters.issue','letters.edit','letters.delete','letters.print'],
    'استفاده‌ها' => ['consumptions.view','consumptions.edit','consumptions.delete'],
    'مالی'       => ['finance.view','finance.create','finance.edit','finance.delete','finance.send'],
    'سیستم'      => [
        'reports.view', 'settings.edit', 'periods.manage',
        'users.view', 'users.manage', 'audit.view', 'tools.manage',
    ],
];
?>

<div class="card" style="max-width:900px;">
    <div class="card-header"><?= $isEdit ? 'ویرایش کاربر' : 'افزودن کاربر' ?></div>
    <div class="card-body">
        <form method="POST" action="<?= $action ?>">
            <?= csrf_field() ?>

            <h6 class="text-primary mb-3">اطلاعات پایه</h6>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label">نام <span class="text-danger">*</span></label>
                    <input type="text" name="name"
                           value="<?= e($old['name'] ?? $user['name'] ?? '') ?>"
                           class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">نام کامل</label>
                    <input type="text" name="full_name"
                           value="<?= e($old['full_name'] ?? $user['full_name'] ?? '') ?>"
                           class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">نام کاربری <span class="text-danger">*</span></label>
                    <input type="text" name="username"
                           value="<?= e($old['username'] ?? $user['username'] ?? '') ?>"
                           class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">ایمیل</label>
                    <input type="email" name="email"
                           value="<?= e($old['email'] ?? $user['email'] ?? '') ?>"
                           class="form-control">
                </div>
            </div>

            <h6 class="text-primary mb-3">رمز عبور</h6>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label">
                        رمز عبور <?= $isEdit ? '(خالی = بدون تغییر)' : '<span class="text-danger">*</span>' ?>
                    </label>
                    <input type="password" name="password" id="password"
                           class="form-control" minlength="6"
                           <?= $isEdit ? '' : 'required' ?>
                           autocomplete="new-password">
                    <div class="form-text">حداقل ۶ کاراکتر</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">تکرار رمز عبور</label>
                    <input type="password" name="password_confirmation" id="password_confirmation"
                           class="form-control" minlength="6"
                           autocomplete="new-password">
                    <div class="form-text" id="password-match-msg"></div>
                </div>
            </div>

            <h6 class="text-primary mb-3">نقش و وضعیت</h6>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label">نقش <span class="text-danger">*</span></label>
                    <select name="role" id="role-select" class="form-select" required>
                        <option value="">— انتخاب —</option>
                        <option value="admin"   <?= $currentRole === 'admin'   ? 'selected' : '' ?>>مدیر سیستم</option>
                        <option value="hr"      <?= $currentRole === 'hr'      ? 'selected' : '' ?>>کارگزینی</option>
                        <option value="finance" <?= $currentRole === 'finance' ? 'selected' : '' ?>>مالی</option>
                        <option value="user"    <?= $currentRole === 'user'    ? 'selected' : '' ?>>کاربر عادی</option>
                    </select>
                    <div class="form-text">مجوزهای پیش‌فرض نقش به‌طور خودکار اعمال می‌شود.</div>
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <div class="form-check">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" id="is_active"
                               class="form-check-input"
                            <?= ($old['is_active'] ?? ($user['is_active'] ?? true)) ? 'checked' : '' ?>>
                        <label for="is_active" class="form-check-label">فعال</label>
                    </div>
                </div>
            </div>

            <h6 class="text-primary mb-3">مجوزهای اضافی</h6>
            <div class="alert alert-info small" id="admin-perms-note" style="display:none;">
                <i class="bi bi-info-circle me-1"></i>
                کاربر با نقش <strong>مدیر سیستم</strong> به‌طور خودکار تمام مجوزها را دارد.
            </div>

            <div id="permissions-container">
                <?php foreach ($groups as $groupName => $keys): ?>
                    <div class="border rounded p-3 mb-3" style="background:#f8fafc;">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <strong class="text-dark"><i class="bi bi-folder me-1"></i> <?= e($groupName) ?></strong>
                            <button type="button" class="btn btn-sm btn-outline-secondary toggle-group"
                                    data-group="<?= e($groupName) ?>">
                                انتخاب همه
                            </button>
                        </div>
                        <div class="row g-2">
                            <?php foreach ($keys as $permKey): ?>
                                <?php
                                $label = $allPerms[$permKey] ?? $permKey;
                                $checked = in_array($permKey, $currentExtraPerms, true);
                                ?>
                                <div class="col-md-6">
                                    <div class="form-check">
                                        <input type="checkbox"
                                               name="permissions[]"
                                               value="<?= e($permKey) ?>"
                                               id="perm-<?= e(str_replace('.','-',$permKey)) ?>"
                                               class="form-check-input perm-checkbox"
                                               data-group="<?= e($groupName) ?>"
                                            <?= $checked ? 'checked' : '' ?>>
                                        <label class="form-check-label small"
                                               for="perm-<?= e(str_replace('.','-',$permKey)) ?>">
                                            <?= e($label) ?>
                                            <code class="text-muted small"><?= e($permKey) ?></code>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="mt-4 d-flex gap-2 pt-3 border-top">
                <button class="btn btn-primary">ذخیره</button>
                <a href="/admin/users" class="btn btn-outline-secondary">انصراف</a>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var pw = document.getElementById('password');
    var pwc = document.getElementById('password_confirmation');
    var msg = document.getElementById('password-match-msg');
    if (pw && pwc && msg) {
        function checkMatch() {
            if (!pwc.value) { msg.textContent = ''; msg.className = 'form-text'; return; }
            if (pw.value === pwc.value) {
                msg.textContent = '✓ رمزها یکسان است';
                msg.className = 'form-text text-success';
            } else {
                msg.textContent = '✗ رمزها یکسان نیستند';
                msg.className = 'form-text text-danger';
            }
        }
        pw.addEventListener('input', checkMatch);
        pwc.addEventListener('input', checkMatch);
    }

    var roleSelect = document.getElementById('role-select');
    var note = document.getElementById('admin-perms-note');
    var container = document.getElementById('permissions-container');

    function updateAdminMode() {
        var isAdmin = roleSelect.value === 'admin';
        if (note) note.style.display = isAdmin ? 'block' : 'none';
        if (container) {
            container.style.opacity = isAdmin ? '0.5' : '1';
            container.style.pointerEvents = isAdmin ? 'none' : 'auto';
        }
    }
    if (roleSelect) {
        roleSelect.addEventListener('change', updateAdminMode);
        updateAdminMode();
    }

    document.querySelectorAll('.toggle-group').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var group = btn.dataset.group;
            var checkboxes = document.querySelectorAll('.perm-checkbox[data-group="' + group + '"]');
            var allChecked = Array.from(checkboxes).every(function (cb) { return cb.checked; });
            checkboxes.forEach(function (cb) { cb.checked = !allChecked; });
            btn.textContent = allChecked ? 'انتخاب همه' : 'لغو همه';
        });
    });

    // ⚡ مجوزهای ضمنی: با انتخاب مجوز عملیاتی، مجوز «مشاهده»ی همان بخش خودکار انتخاب می‌شود
    var implies = {
        'employees.edit': 'employees.view', 'employees.import': 'employees.view',
        'restaurants.manage': 'restaurants.view', 'restaurants.import': 'restaurants.view',
        'letters.issue': 'letters.view', 'letters.edit': 'letters.view',
        'letters.delete': 'letters.view', 'letters.print': 'letters.view',
        'consumptions.edit': 'consumptions.view', 'consumptions.delete': 'consumptions.view',
        'finance.create': 'finance.view', 'finance.edit': 'finance.view',
        'finance.delete': 'finance.view', 'finance.send': 'finance.view',
        'users.manage': 'users.view'
    };
    document.querySelectorAll('.perm-checkbox').forEach(function (cb) {
        cb.addEventListener('change', function () {
            if (!cb.checked) return;
            var base = implies[cb.value];
            if (!base) return;
            var baseEl = document.getElementById('perm-' + base.replace('.', '-'));
            if (baseEl && !baseEl.checked) baseEl.checked = true;
        });
    });
})();
</script>