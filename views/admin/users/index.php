<?php
$roleLabels = ['admin'=>'مدیر','hr'=>'کارگزینی','finance'=>'مالی','user'=>'کاربر'];
$hasFilters = !empty($search) || !empty($role);
$hasSort = !empty($_GET['sort']) || !empty($_GET['dir']);
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>
            <i class="bi bi-person-badge me-1"></i> کاربران
            <span class="badge bg-secondary ms-2"><?= fa_digits($result['total']) ?></span>
        </span>
        <?php if (\App\Auth::can('users.manage')): ?>
            <a href="/admin/users/create" class="btn btn-sm btn-primary">
                <i class="bi bi-plus-lg me-1"></i> افزودن
            </a>
        <?php endif; ?>
    </div>

    <div class="card-body">

        <form method="GET" action="/admin/users" class="mb-3">
            <input type="hidden" name="sort" value="<?= e($sort ?? 'created_at') ?>">
            <input type="hidden" name="dir"  value="<?= e($dir ?? 'desc') ?>">

            <div class="card bg-light border mb-3">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <small class="text-muted"><i class="bi bi-funnel me-1"></i> فیلتر</small>
                        <?php if ($hasFilters || $hasSort): ?>
                            <a href="/admin/users" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-x-lg me-1"></i> پاک کردن همه
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-5">
                            <input type="text" name="q" value="<?= e($search) ?>"
                                   class="form-control form-control-sm"
                                   placeholder="نام کاربری، نام، ایمیل">
                        </div>
                        <div class="col-md-3">
                            <select name="role" class="form-select form-select-sm">
                                <option value="">همه نقش‌ها</option>
                                <option value="admin"   <?= $role === 'admin'   ? 'selected' : '' ?>>مدیر</option>
                                <option value="hr"      <?= $role === 'hr'      ? 'selected' : '' ?>>کارگزینی</option>
                                <option value="finance" <?= $role === 'finance' ? 'selected' : '' ?>>مالی</option>
                                <option value="user"    <?= $role === 'user'    ? 'selected' : '' ?>>کاربر</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-dark w-100">
                                <i class="bi bi-funnel me-1"></i> اعمال
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead style="background:#f8fafc;">
                    <tr>
                        <th><?= sort_header('username', 'نام کاربری') ?></th>
                        <th><?= sort_header('name', 'نام') ?></th>
                        <th><?= sort_header('role', 'نقش') ?></th>
                        <th>مجوزها</th>
                        <th><?= sort_header('is_active', 'وضعیت') ?></th>
                        <th><?= sort_header('last_login_at', 'آخرین ورود') ?></th>
                        <th class="text-end">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($result['data'])): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">موردی یافت نشد.</td></tr>
                    <?php else: ?>
                        <?php foreach ($result['data'] as $usr): ?>
                            <?php
                            $extraPerms = [];
                            if (!empty($usr['permissions'])) {
                                $raw = $usr['permissions'];
                                if (is_string($raw)) $extraPerms = json_decode($raw, true) ?: [];
                                elseif (is_array($raw)) $extraPerms = $raw;
                            }
                            ?>
                            <tr>
                                <td><code><?= e($usr['username']) ?></code></td>
                                <td><?= e($usr['full_name'] ?? $usr['name']) ?></td>
                                <td>
                                    <span class="badge bg-primary">
                                        <?= e($roleLabels[$usr['role']] ?? $usr['role']) ?>
                                    </span>
                                </td>
                                <td class="small">
                                    <?php if ($usr['role'] === 'admin'): ?>
                                        <span class="badge bg-success">همه</span>
                                    <?php elseif (!empty($extraPerms)): ?>
                                        <span class="badge bg-light text-dark border">
                                            +<?= fa_digits(count($extraPerms)) ?> اضافی
                                        </span>
                                    <?php else: ?>
                                        <span class="text-muted">پیش‌فرض</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= $usr['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                                        <?= $usr['is_active'] ? 'فعال' : 'غیرفعال' ?>
                                    </span>
                                </td>
                                <td class="small text-muted">
                                    <?= $usr['last_login_at'] ? jdate($usr['last_login_at'], 'Y/m/d H:i') : '—' ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <?php if (\App\Auth::can('users.manage')): ?>
                                    <a href="/admin/users/<?= (int) $usr['id'] ?>/edit"
                                       class="btn btn-sm btn-outline-primary" title="ویرایش">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php if ($usr['locked_until'] && strtotime($usr['locked_until']) > time()): ?>
                                        <form method="POST" action="/admin/users/<?= (int) $usr['id'] ?>/unlock"
                                              class="d-inline">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-warning" title="باز کردن قفل">
                                                <i class="bi bi-unlock"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="POST" action="/admin/users/<?= (int) $usr['id'] ?>/delete"
                                          class="d-inline" onsubmit="return confirm('حذف شود؟')">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-outline-danger" title="حذف">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </form>
                                    <?php endif; ?>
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