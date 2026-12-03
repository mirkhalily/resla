<?php
$statusLabels = ['draft'=>'پیش‌نویس','sent'=>'ارسال شده','canceled'=>'ابطال'];
$statusColors = ['draft'=>'warning','sent'=>'success','canceled'=>'secondary'];

$hasFilters = !empty($filters['status']);
$hasSort = !empty($_GET['sort']) || !empty($_GET['dir']);
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>
            <i class="bi bi-cash-coin me-1"></i> دسته‌های مالی
            <span class="badge bg-secondary ms-2"><?= fa_digits($result['total']) ?></span>
        </span>
        <?php if (\App\Auth::can('finance.create')): ?>
        <a href="/finance/batches/preview" class="btn btn-sm btn-success">
            <i class="bi bi-plus-lg me-1"></i> ساخت دسته جدید
        </a>
        <?php endif; ?>
    </div>

    <div class="card-body">

        <form method="GET" action="/finance/batches" class="mb-3">
            <input type="hidden" name="sort" value="<?= e($sort ?? 'exported_at') ?>">
            <input type="hidden" name="dir"  value="<?= e($dir ?? 'desc') ?>">

            <div class="card bg-light border mb-3">
                <div class="card-body py-2">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <small class="text-muted"><i class="bi bi-funnel me-1"></i> فیلتر</small>
                        <?php if ($hasFilters || $hasSort): ?>
                            <a href="/finance/batches" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-x-lg me-1"></i> پاک کردن همه
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="row g-2">
                        <div class="col-md-4">
                            <select name="status" class="form-select form-select-sm">
                                <option value="">همه وضعیت‌ها</option>
                                <option value="draft"    <?= $filters['status'] === 'draft'    ? 'selected' : '' ?>>پیش‌نویس</option>
                                <option value="sent"     <?= $filters['status'] === 'sent'     ? 'selected' : '' ?>>ارسال شده</option>
                                <option value="canceled" <?= $filters['status'] === 'canceled' ? 'selected' : '' ?>>ابطال</option>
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
                        <th><?= sort_header('batch_number', 'شماره', 'exported_at') ?></th>
                        <th><?= sort_header('period_from', 'بازه', 'exported_at') ?></th>
                        <th><?= sort_header('item_count', 'تعداد', 'exported_at') ?></th>
                        <th><?= sort_header('total_amount', 'مبلغ', 'exported_at') ?></th>
                        <th><?= sort_header('status', 'وضعیت', 'exported_at') ?></th>
                        <th><?= sort_header('exported_at', 'تاریخ', 'exported_at') ?></th>
                        <th class="text-end">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($result['data'])): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">دسته‌ای یافت نشد.</td></tr>
                    <?php else: ?>
                        <?php foreach ($result['data'] as $b): ?>
                            <tr>
                                <td><code><?= fa_digits($b['batch_number']) ?></code></td>
                                <td class="small">
                                    <?= jdate($b['period_from']) ?> — <?= jdate($b['period_to']) ?>
                                </td>
                                <td class="text-center"><?= fa_digits((int) $b['item_count']) ?></td>
                                <td><?= money($b['total_amount']) ?> ریال</td>
                                <td>
                                    <span class="badge bg-<?= $statusColors[$b['status']] ?? 'secondary' ?>">
                                        <?= e($statusLabels[$b['status']] ?? $b['status']) ?>
                                    </span>
                                </td>
                                <td class="small text-muted">
                                    <?= jdate($b['exported_at'], 'Y/m/d H:i') ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="/finance/batches/<?= (int) $b['id'] ?>"
                                       class="btn btn-sm btn-outline-primary" title="مشاهده">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="/finance/batches/<?= (int) $b['id'] ?>/export"
                                       class="btn btn-sm btn-outline-success" title="CSV">
                                        <i class="bi bi-download"></i>
                                    </a>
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