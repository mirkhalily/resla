<?php
$u = \App\Auth::user();
// ⚡ بررسی مجوزها (نه نقش) — مطابق Auth::can
$canEdit   = \App\Auth::can('employees.edit');
$canImport = \App\Auth::can('employees.import');
$canIssue  = \App\Auth::can('letters.issue');

$hasFilters = false;
foreach ($filters as $v) {
    if ($v !== '' && $v !== null) { $hasFilters = true; break; }
}
$hasSort = !empty($_GET['sort']) || !empty($_GET['dir']);
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>
            <i class="bi bi-people me-1"></i> کارکنان
            <span class="badge bg-secondary ms-2"><?= fa_digits($result['total']) ?></span>
        </span>
        <?php if ($canEdit || $canImport): ?>
            <div class="d-flex gap-2">
                <?php if ($canImport): ?>
                    <a href="/admin/import" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-upload me-1"></i> ایمپورت
                    </a>
                <?php endif; ?>
                <?php if ($canEdit): ?>
                    <a href="/admin/employees/create" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg me-1"></i> افزودن
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="card-body">

        <?php if (!empty($activePeriod)): ?>
            <div class="alert alert-info small mb-3 d-flex align-items-center">
                <i class="bi bi-calendar-check me-2" style="font-size:20px;"></i>
                <div>
                    <strong>دوره فعال:</strong> <?= e($activePeriod['title']) ?>
                    (<?= jdate($activePeriod['start_date']) ?> تا <?= jdate($activePeriod['end_date']) ?>)
                    — نرخ هر نفر: <strong><?= money($activePeriod['amount_per_person']) ?> ریال</strong>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-warning small mb-3">
                <i class="bi bi-exclamation-triangle me-1"></i>
                هیچ دوره‌ی فعالی وجود ندارد. تا تعریف دوره، صدور نامه ممکن نیست.
            </div>
        <?php endif; ?>

        <!-- ═══════════ فیلترها ═══════════ -->
        <form method="GET" action="/admin/employees" class="mb-3">
            <input type="hidden" name="sort" value="<?= e($sort) ?>">
            <input type="hidden" name="dir" value="<?= e($dir) ?>">

            <div class="card bg-light border mb-3">
                <div class="card-body py-2">

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <small class="text-muted">
                            <i class="bi bi-funnel me-1"></i> فیلتر پیشرفته
                        </small>
                        <?php if ($hasFilters || $hasSort): ?>
                            <a href="/admin/employees" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-x-lg me-1"></i> پاک کردن همه
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="row g-2 mb-2">
                        <div class="col-md-3">
                            <input type="text" name="q" value="<?= e($filters['q']) ?>"
                                   class="form-control form-control-sm"
                                   placeholder="جستجوی کلی">
                        </div>
                        <div class="col-md-2">
                            <select name="gender" class="form-select form-select-sm">
                                <option value="">همه جنسیت‌ها</option>
                                <option value="male"   <?= $filters['gender'] === 'male'   ? 'selected' : '' ?>>مرد</option>
                                <option value="female" <?= $filters['gender'] === 'female' ? 'selected' : '' ?>>زن</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="text" name="first_name" value="<?= e($filters['first_name']) ?>"
                                   class="form-control form-control-sm" placeholder="نام">
                        </div>
                        <div class="col-md-2">
                            <input type="text" name="last_name" value="<?= e($filters['last_name']) ?>"
                                   class="form-control form-control-sm" placeholder="نام خانوادگی">
                        </div>
                        <div class="col-md-2">
                            <input type="text" name="national_id" value="<?= e($filters['national_id']) ?>"
                                   class="form-control form-control-sm" placeholder="کد ملی">
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-2">
                            <input type="text" name="personnel_code" value="<?= e($filters['personnel_code']) ?>"
                                   class="form-control form-control-sm" placeholder="کد پرسنلی">
                        </div>
                        <div class="col-md-2">
                            <input type="text" name="phone" value="<?= e($filters['phone']) ?>"
                                   class="form-control form-control-sm" placeholder="تلفن">
                        </div>
                        <div class="col-md-2">
                            <input type="text" name="workplace" value="<?= e($filters['workplace']) ?>"
                                   class="form-control form-control-sm" placeholder="محل خدمت">
                        </div>
                        <div class="col-md-2">
                            <input type="text" name="cooperation_type" value="<?= e($filters['cooperation_type']) ?>"
                                   class="form-control form-control-sm" placeholder="نوع همکاری">
                        </div>
                        <div class="col-md-1">
                            <input type="number" name="family_count_from"
                                   value="<?= e($filters['family_count_from']) ?>"
                                   class="form-control form-control-sm" placeholder="از"
                                   min="1" max="30">
                        </div>
                        <div class="col-md-1">
                            <input type="number" name="family_count_to"
                                   value="<?= e($filters['family_count_to']) ?>"
                                   class="form-control form-control-sm" placeholder="تا"
                                   min="1" max="30">
                        </div>
                        <div class="col-md-1">
                            <select name="is_active" class="form-select form-select-sm">
                                <option value="">همه</option>
                                <option value="1" <?= $filters['is_active'] === '1' ? 'selected' : '' ?>>فعال</option>
                                <option value="0" <?= $filters['is_active'] === '0' ? 'selected' : '' ?>>غیرفعال</option>
                            </select>
                        </div>
                        <div class="col-md-1">
                            <button type="submit" class="btn btn-sm btn-dark w-100">
                                <i class="bi bi-funnel"></i>
                            </button>
                        </div>
                    </div>

                </div>
            </div>
        </form>

        <!-- ═══════════ جدول ═══════════ -->
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead style="background:#f8fafc;">
                    <tr>
                        <th><?= sort_header('personnel_code', 'کد پرسنلی') ?></th>
                        <th><?= sort_header('gender', 'جنسیت') ?></th>
                        <th><?= sort_header('last_name', 'نام خانوادگی') ?></th>
                        <th><?= sort_header('first_name', 'نام') ?></th>
                        <th><?= sort_header('national_id', 'کد ملی') ?></th>
                        <th><?= sort_header('family_count', 'خانواده') ?></th>
                        <th><?= sort_header('phone', 'تلفن') ?></th>
                        <th><?= sort_header('workplace', 'محل خدمت') ?></th>
                        <th><?= sort_header('cooperation_type', 'نوع همکاری') ?></th>
                        <th><?= sort_header('is_active', 'وضعیت') ?></th>
                        <th class="text-end">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($result['data'])): ?>
                        <tr><td colspan="11" class="text-center text-muted py-4">موردی یافت نشد.</td></tr>
                    <?php else: ?>
                        <?php foreach ($result['data'] as $emp): ?>
                            <?php $issuedLetter = $letterMap[(int) $emp['id']] ?? null; ?>
                            <tr>
                                <td><code class="small"><?= fa_digits($emp['personnel_code'] ?? '—') ?></code></td>
                                <td>
                                    <?php if ($emp['gender'] === 'male'): ?>
                                        <span class="badge bg-primary">مرد</span>
                                    <?php elseif ($emp['gender'] === 'female'): ?>
                                        <span class="badge" style="background:#ec4899;">زن</span>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($emp['last_name']) ?></td>
                                <td><?= e($emp['first_name']) ?></td>
                                <td class="text-muted small"><?= e(\App\NationalId::mask($emp['national_id'])) ?></td>
                                <td class="text-center"><?= fa_digits((int) $emp['family_count']) ?></td>
                                <td class="small"><?= fa_digits($emp['phone'] ?? '—') ?></td>
                                <td class="small"><?= e($emp['workplace'] ?? '—') ?></td>
                                <td class="small"><?= e($emp['cooperation_type'] ?? '—') ?></td>
                                <td>
                                    <span class="badge <?= $emp['is_active'] ? 'bg-success' : 'bg-secondary' ?>">
                                        <?= $emp['is_active'] ? 'فعال' : 'غیرفعال' ?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <?php if (!$emp['is_active']): ?>
                                        <span class="text-muted small">—</span>
                                    <?php elseif ($issuedLetter): ?>
                                        <button class="btn btn-sm btn-secondary" disabled>
                                            <i class="bi bi-check-circle me-1"></i> صادر شده
                                        </button>
                                    <?php elseif (!empty($activePeriod) && $canIssue): ?>
                                        <a href="/hr/letters/create?employee_id=<?= (int) $emp['id'] ?>"
                                           class="btn btn-sm btn-success" title="صدور">
                                            <i class="bi bi-file-earmark-plus me-1"></i> صدور
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>

                                    <a href="/admin/employees/<?= (int) $emp['id'] ?>/letters"
                                       class="btn btn-sm btn-outline-primary" title="سابقه">
                                        <i class="bi bi-clock-history"></i>
                                    </a>
                                    <?php if ($canEdit): ?>
                                        <a href="/admin/employees/<?= (int) $emp['id'] ?>/edit"
                                           class="btn btn-sm btn-outline-secondary" title="ویرایش">
                                            <i class="bi bi-pencil"></i>
                                        </a>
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