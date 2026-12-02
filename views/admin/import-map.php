<?php
$availableFields = \App\Services\ImportService::TARGET_FIELDS;
?>
<div class="card">
    <div class="card-header d-flex justify-content-between">
        <span><i class="bi bi-arrow-left-right me-1"></i> نگاشت ستون‌ها</span>
        <span class="text-muted small"><?= e($originalName) ?></span>
    </div>
    <div class="card-body">

        <div class="alert alert-info small">
            هر ستون فایل را به فیلد موردنظر اختصاص دهید. ستون‌های بدون استفاده را روی «نادیده بگیر» بگذارید.
            <br><strong>الزامی:</strong> نام، نام خانوادگی، کد ملی.
        </div>

        <form method="POST" action="/admin/import/preview">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">

            <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle">
                    <thead style="background:#f8fafc;">
                        <tr>
                            <th style="width:40px;">#</th>
                            <th>ستون فایل</th>
                            <th>نمونه‌ی مقدار</th>
                            <th>فیلد مقصد</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($headers as $i => $h): ?>
                            <tr>
                                <td class="text-muted small"><?= fa_digits($i + 1) ?></td>
                                <td><strong><?= e($h) ?></strong></td>
                                <td class="small text-muted">
                                    <?php
                                    $samples = [];
                                    foreach ($sampleRows as $sr) {
                                        $v = $sr[$i] ?? '';
                                        if ($v !== null && trim((string)$v) !== '') $samples[] = $v;
                                    }
                                    echo e(implode('، ', array_slice($samples, 0, 2)));
                                    ?>
                                </td>
                                <td>
                                    <select name="mapping[<?= $i ?>]" class="form-select form-select-sm">
                                        <option value="_ignore" <?= ($autoMap[$i] ?? '') === '_ignore' ? 'selected' : '' ?>>
                                            — نادیده بگیر —
                                        </option>
                                        <?php foreach ($availableFields as $key => $label): ?>
                                            <option value="<?= e($key) ?>" <?= ($autoMap[$i] ?? '') === $key ? 'selected' : '' ?>>
                                                <?= e($label) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="d-flex gap-2 mt-3">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-eye me-1"></i> پیش‌نمایش
                </button>
                <a href="/admin/import" class="btn btn-outline-secondary">انصراف</a>
            </div>
        </form>
    </div>
</div>