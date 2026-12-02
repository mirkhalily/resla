<?php
$_SESSION['_import_errors'] = $_SESSION['_import_errors'] ?? [];
$importErrors = $_SESSION['_import_errors'];
unset($_SESSION['_import_errors']);
?>

<div class="row g-3">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-upload me-1"></i> ایمپورت پرسنل از فایل</span>
                <a href="/admin/import/sample" class="btn btn-sm btn-outline-success">
                    <i class="bi bi-download me-1"></i> دانلود فایل نمونه
                </a>
            </div>
            <div class="card-body">

                <div class="alert alert-info small">
                    <strong>📋 راهنما:</strong>
                    پس از آپلود، مرحله‌ی <strong>نگاشت ستون‌ها</strong> نمایش داده می‌شود و می‌توانید هر ستون فایل را به یک فیلد مشخص اختصاص دهید.
                    سپس <strong>پیش‌نمایش</strong> نشان داده می‌شود.
                </div>

                <form method="POST" action="/admin/import/map" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">فایل (CSV یا XLSX — حداکثر ۱۵ مگابایت)</label>
                        <input type="file" name="file" class="form-control" accept=".csv,.txt,.xlsx,.xls" required>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-arrow-left-right me-1"></i> مرحله بعد — نگاشت ستون‌ها
                    </button>
                </form>

                <?php if (!empty($importErrors)): ?>
                    <hr>
                    <h6 class="text-danger">
                        <i class="bi bi-exclamation-triangle"></i>
                        خطاهای ایمپورت قبلی (<?= fa_digits(count($importErrors)) ?> مورد):
                    </h6>
                    <div class="alert alert-danger small" style="max-height:300px; overflow-y:auto;">
                        <ul class="mb-0">
                            <?php foreach ($importErrors as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-clock-history me-1"></i> ایمپورت‌های اخیر</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead style="background:#f8fafc;">
                        <tr><th>تاریخ</th><th class="text-center">موفق</th><th class="text-center">خطا</th><th>کاربر</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3 small">ایمپورتی ثبت نشده.</td></tr>
                        <?php else: ?>
                            <?php foreach ($logs as $l): ?>
                                <tr>
                                    <td class="small"><?= jdate($l['imported_at'], 'Y/m/d H:i') ?></td>
                                    <td class="text-center"><span class="badge bg-success"><?= fa_digits((int)$l['success_rows']) ?></span></td>
                                    <td class="text-center">
                                        <?php if ((int)$l['failed_rows'] > 0): ?>
                                            <span class="badge bg-danger"><?= fa_digits((int)$l['failed_rows']) ?></span>
                                        <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                                    </td>
                                    <td class="small text-muted"><?= e($l['user_name'] ?? $l['username'] ?? '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>