<?php
$hasFilters = !empty($search) || !empty($active);
$hasSort = !empty($_GET['sort']) || !empty($_GET['dir']);
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>
            <i class="bi bi-shop me-1"></i> رستوران‌ها
            <span class="badge bg-secondary ms-2"><?= fa_digits($result['total']) ?></span>
        </span>
        <div class="d-flex gap-2">
            <?php if (\App\Auth::can('restaurants.import')): ?>
                <a href="/admin/restaurants/import" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-upload me-1"></i> ایمپورت
                </a>
            <?php endif; ?>
            <?php if (\App\Auth::can('restaurants.manage')): ?>
                <a href="/admin/restaurants/create" class="btn btn-sm btn-primary">
                    <i class="bi bi-plus-lg me-1"></i> افزودن
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card-body">

        <form method="GET" action="/admin/restaurants" class="mb-3">
            <input type="hidden" name="sort" value="<?= e($sort ?? 'name') ?>">
            <input type="hidden" name="dir"  value="<?= e($dir ?? 'asc') ?>">

            <div class="card bg-light border mb-3">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <small class="text-muted"><i class="bi bi-funnel me-1"></i> فیلتر</small>
                        <?php if ($hasFilters || $hasSort): ?>
                            <a href="/admin/restaurants" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-x-lg me-1"></i> پاک کردن همه
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-5">
                            <input type="text" name="q" value="<?= e($search) ?>"
                                   class="form-control form-control-sm"
                                   placeholder="نام یا تلفن">
                        </div>
                        <div class="col-md-3">
                            <select name="active" class="form-select form-select-sm">
                                <option value="">همه وضعیت‌ها</option>
                                <option value="1" <?= $active === '1' ? 'selected' : '' ?>>فعال</option>
                                <option value="0" <?= $active === '0' ? 'selected' : '' ?>>غیرفعال</option>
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
                        <th><?= sort_header('name', 'نام', 'name') ?></th>
                        <th><?= sort_header('address', 'آدرس', 'name') ?></th>
                        <th><?= sort_header('phone', 'تلفن', 'name') ?></th>
                        <th><?= sort_header('is_active', 'وضعیت', 'name') ?></th>
                        <th class="text-end">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($result['data'])): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">موردی یافت نشد.</td></tr>
                    <?php else: ?>
                        <?php foreach ($result['data'] as $r): ?>
                            <tr>
                                <td><?= e($r['name']) ?></td>
                                <td class="small text-muted"><?= e(mb_substr((string) ($r['address'] ?? '—'), 0, 60)) ?></td>
                                <td class="small"><?= e($r['phone'] ?? '—') ?></td>
                                <td>
                                    <span class="badge <?= $r['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                                        <?= $r['is_active'] ? 'فعال' : 'غیرفعال' ?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="/admin/restaurants/<?= (int) $r['id'] ?>/referrals"
                                       class="btn btn-sm btn-outline-success" title="معرفی شده‌ها">
                                        <i class="bi bi-person-lines-fill me-1"></i> معرفی شده‌ها
                                    </a>
                                    <?php if (\App\Auth::can('restaurants.manage')): ?>
                                        <a href="/admin/restaurants/<?= (int) $r['id'] ?>/edit"
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <form method="POST" action="/admin/restaurants/<?= (int) $r['id'] ?>/delete"
                                              class="d-inline" onsubmit="return confirm('حذف شود؟')">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-danger">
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