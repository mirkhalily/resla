<?php
$statusLabels = ['pending'=>'در انتظار','confirmed'=>'تأیید','rejected'=>'رد'];
$statusColors = ['pending'=>'warning','confirmed'=>'success','rejected'=>'danger'];

$hasFilters = !empty($filters['status']) || !empty($filters['restaurant_id']);
$hasSort = !empty($_GET['sort']) || !empty($_GET['dir']);
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>
            <i class="bi bi-receipt me-1"></i> استفاده شده‌ها
            <span class="badge bg-secondary ms-2"><?= fa_digits($result['total']) ?></span>
        </span>
        <?php if (\App\Auth::can('consumptions.edit')): ?>
            <a href="/hr/consumptions/create" class="btn btn-sm btn-primary">
                <i class="bi bi-plus-lg me-1"></i> ثبت استفاده
            </a>
        <?php endif; ?>
    </div>

    <div class="card-body">

        <form method="GET" action="/hr/consumptions" class="mb-3">
            <input type="hidden" name="sort" value="<?= e($sort ?? 'visit_date') ?>">
            <input type="hidden" name="dir"  value="<?= e($dir ?? 'desc') ?>">

            <div class="card bg-light border mb-3">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <small class="text-muted"><i class="bi bi-funnel me-1"></i> فیلتر</small>
                        <?php if ($hasFilters || $hasSort): ?>
                            <a href="/hr/consumptions" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-x-lg me-1"></i> پاک کردن همه
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-3">
                            <select name="status" class="form-select form-select-sm">
                                <option value="">همه وضعیت‌ها</option>
                                <option value="pending"   <?= ($filters['status'] ?? '') === 'pending'   ? 'selected' : '' ?>>در انتظار</option>
                                <option value="confirmed" <?= ($filters['status'] ?? '') === 'confirmed' ? 'selected' : '' ?>>تأیید</option>
                                <option value="rejected"  <?= ($filters['status'] ?? '') === 'rejected'  ? 'selected' : '' ?>>رد</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <select name="restaurant_id" class="form-select form-select-sm">
                                <option value="">همه رستوران‌ها</option>
                                <?php foreach ($restaurants as $r): ?>
                                    <option value="<?= (int) $r['id'] ?>"
                                        <?= (string) ($filters['restaurant_id'] ?? '') === (string) $r['id'] ? 'selected' : '' ?>>
                                        <?= e($r['name']) ?>
                                    </option>
                                <?php endforeach; ?>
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
                        <th>شماره نامه</th>
                        <th>کارمند</th>
                        <th>رستوران</th>
                        <th><?= sort_header('visit_date', 'تاریخ مراجعه', 'visit_date') ?></th>
                        <th><?= sort_header('amount_used', 'مبلغ', 'visit_date') ?></th>
                        <th><?= sort_header('status', 'وضعیت', 'visit_date') ?></th>
                        <th>در دسته مالی</th>
                        <th class="text-end">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($result['data'])): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">موردی یافت نشد.</td></tr>
                    <?php else: ?>
                        <?php foreach ($result['data'] as $cr): ?>
                            <tr>
                                <td>
                                    <a href="/hr/letters/<?= (int) $cr['referral_letter_id'] ?>"
                                       class="text-decoration-none">
                                        <code><?= fa_digits($cr['letter_number'] ?? '—') ?></code>
                                    </a>
                                </td>
                                <td><?= e(($cr['first_name'] ?? '') . ' ' . ($cr['last_name'] ?? '')) ?></td>
                                <td><?= e($cr['restaurant_name'] ?? '—') ?></td>
                                <td><?= jdate($cr['visit_date']) ?></td>
                                <td><?= money($cr['amount_used']) ?> ریال</td>
                                <td>
                                    <span class="badge bg-<?= $statusColors[$cr['status']] ?? 'secondary' ?>">
                                        <?= e($statusLabels[$cr['status']] ?? $cr['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($cr['in_batch']): ?>
                                        <span class="badge bg-success">بله</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">خیر</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <?php if ($cr['status'] === 'pending'): ?>
                                        <form method="POST" action="/hr/consumptions/<?= (int) $cr['id'] ?>/confirm"
                                              class="d-inline">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-success" title="تأیید">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>
                                        <button class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#reject-<?= (int) $cr['id'] ?>"
                                                title="رد">
                                            <i class="bi bi-x-lg"></i>
                                        </button>

                                        <div class="modal fade" id="reject-<?= (int) $cr['id'] ?>">
                                            <div class="modal-dialog">
                                                <form method="POST" action="/hr/consumptions/<?= (int) $cr['id'] ?>/reject"
                                                      class="modal-content">
                                                    <?= csrf_field() ?>
                                                    <div class="modal-header">
                                                        <h6 class="modal-title">رد رکورد</h6>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <label class="form-label">دلیل رد</label>
                                                        <textarea name="reason" class="form-control" rows="3" required></textarea>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button class="btn btn-danger">رد</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (empty($cr['in_batch']) && \App\Auth::can('consumptions.delete')): ?>
                                        <form method="POST" action="/hr/consumptions/<?= (int) $cr['id'] ?>/delete"
                                              class="d-inline" onsubmit="return confirm('این رکورد مصرف برای همیشه حذف شود؟')">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-danger" title="حذف">
                                                <i class="bi bi-trash"></i>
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