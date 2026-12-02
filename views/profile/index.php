<?php
$u = $user;
$effectivePerms = \App\Auth::effectivePermissions();
?>
<div class="row g-3" style="max-width:1000px;">

    <!-- ═══════ ستون چپ: اطلاعات ═══════ -->
    <div class="col-md-7">
        <div class="card">
            <div class="card-header"><i class="bi bi-person-circle me-1"></i> اطلاعات شخصی</div>
            <div class="card-body">
                <form method="POST" action="/profile">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">نام <span class="text-danger">*</span></label>
                            <input type="text" name="name" value="<?= e($u['name']) ?>"
                                   class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">نام کامل</label>
                            <input type="text" name="full_name" value="<?= e($u['full_name'] ?? '') ?>"
                                   class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">نام کاربری</label>
                            <input type="text" value="<?= e($u['username']) ?>"
                                   class="form-control" readonly disabled>
                            <div class="form-text">نام کاربری قابل تغییر نیست</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">ایمیل</label>
                            <input type="email" name="email" value="<?= e($u['email'] ?? '') ?>"
                                   class="form-control">
                        </div>
                    </div>
                    <div class="d-flex gap-2 mt-4 pt-3 border-top">
                        <button class="btn btn-primary">
                            <i class="bi bi-check-circle me-1"></i> ذخیره تغییرات
                        </button>
                        <a href="/profile/password" class="btn btn-outline-secondary">
                            <i class="bi bi-key me-1"></i> تغییر رمز عبور
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ═══════ ستون راست: خلاصه ═══════ -->
    <div class="col-md-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-info-circle me-1"></i> خلاصه حساب</div>
            <div class="card-body">
                <table class="table table-sm mb-0">
                    <tr>
                        <td class="text-muted">نقش:</td>
                        <td class="text-end">
                            <span class="badge bg-primary">
                                <?= e(['admin'=>'مدیر سیستم','hr'=>'کارگزینی','finance'=>'مالی','user'=>'کاربر عادی'][$u['role']] ?? $u['role']) ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">آخرین ورود:</td>
                        <td class="text-end small">
                            <?= !empty($u['last_login_at']) ? jdate($u['last_login_at'], 'Y/m/d H:i') : '—' ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">تعداد مجوزها:</td>
                        <td class="text-end"><?= fa_digits(count($effectivePerms)) ?></td>
                    </tr>
                </table>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><i class="bi bi-shield-check me-1"></i> مجوزهای من</div>
            <div class="card-body">
                <?php if (empty($effectivePerms)): ?>
                    <p class="text-muted small mb-0">هیچ مجوز خاصی ندارید.</p>
                <?php else: ?>
                    <div class="d-flex flex-wrap gap-1">
                        <?php foreach ($effectivePerms as $p): ?>
                            <?php $label = \App\Auth::PERMISSIONS[$p] ?? $p; ?>
                            <span class="badge bg-light text-dark border small" title="<?= e($p) ?>">
                                <?= e($label) ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>