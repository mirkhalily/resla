<?php
/**
 * نمایش فایل لاگ
 * @var array  $lines (۵۰۰ خط آخر، جدیدترین اول)
 * @var string $file
 */
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>
            <i class="bi bi-file-text me-1"></i>
            لاگ: <code><?= e($file) ?>.log</code>
        </span>
        <a href="/admin/tools" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-right me-1"></i> بازگشت
        </a>
    </div>
    <div class="card-body">
        <div class="alert alert-light border small">
            ۵۰۰ خط آخر — جدیدترین در بالا. مسیر:
            <code>storage/logs/<?= e($file) ?>.log</code>
        </div>
        <div class="border rounded p-3" style="background:#0f172a; max-height:70vh; overflow:auto;">
            <?php if (empty($lines)): ?>
                <div class="text-center text-muted py-4">لاگ خالی است.</div>
            <?php else: ?>
                <pre style="background:transparent; color:#e2e8f0; direction:ltr; text-align:left;
                            margin:0; font-size:12px; line-height:1.8; white-space:pre-wrap; word-break:break-all;"><?php foreach ($lines as $line): ?><?= e($line) . "\n" ?><?php endforeach; ?></pre>
            <?php endif; ?>
        </div>
    </div>
</div>
