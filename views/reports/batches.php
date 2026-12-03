<?php $statusLabels = ['draft'=>'پیش‌نویس','sent'=>'ارسال شده','canceled'=>'ابطال']; ?>
<div class="card">
    <div class="card-header"><i class="bi bi-list-check me-1"></i> گزارش دسته‌های مالی</div>
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-3">
                <select name="status" class="form-select form-select-sm">
                    <option value="">همه وضعیت‌ها</option>
                    <option value="draft"    <?= ($filters['status'] ?? '') === 'draft'    ? 'selected' : '' ?>>پیش‌نویس</option>
                    <option value="sent"     <?= ($filters['status'] ?? '') === 'sent'     ? 'selected' : '' ?>>ارسال شده</option>
                    <option value="canceled" <?= ($filters['status'] ?? '') === 'canceled' ? 'selected' : '' ?>>ابطال</option>
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-sm btn-dark w-100">فیلتر</button></div>
        </form>

        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th><?= sort_header('batch_number', 'شماره') ?></th>
                        <th><?= sort_header('period_from', 'بازه') ?></th>
                        <th><?= sort_header('item_count', 'تعداد') ?></th>
                        <th><?= sort_header('total_amount', 'مبلغ') ?></th>
                        <th><?= sort_header('status', 'وضعیت') ?></th>
                        <th><?= sort_header('exported_at', 'تاریخ') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($result['data'])): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">موردی یافت نشد.</td></tr>
                    <?php else: ?>
                        <?php foreach ($result['data'] as $b): ?>
                            <tr>
                                <td><code><?= fa_digits($b['batch_number']) ?></code></td>
                                <td class="small"><?= jdate($b['period_from']) ?> — <?= jdate($b['period_to']) ?></td>
                                <td><?= fa_digits($b['item_count']) ?></td>
                                <td><?= money($b['total_amount']) ?></td>
                                <td><?= e($statusLabels[$b['status']] ?? $b['status']) ?></td>
                                <td class="small text-muted"><?= jdate($b['exported_at'], 'Y/m/d H:i') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php require __DIR__ . '/../layouts/partials/pagination.php'; ?>
    </div>
</div>