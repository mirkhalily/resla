<div class="row g-3">
    <!-- ═══════ دسته‌های پیش‌نویس ═══════ -->
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>
                    <i class="bi bi-hourglass-split me-1 text-warning"></i>
                    دسته‌های پیش‌نویس (آماده ارسال به مالی)
                    <span class="badge bg-warning text-dark ms-1"><?= fa_digits(count($drafts ?? [])) ?></span>
                </span>
                <a href="/finance/batches" class="btn btn-sm btn-outline-primary">
                    مدیریت دسته‌ها
                </a>
            </div>
            <div class="card-body">
                <?php if (empty($drafts)): ?>
                    <p class="text-muted small mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        هیچ دسته‌ی پیش‌نویسی وجود ندارد.
                    </p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead style="background:#f8fafc;">
                                <tr>
                                    <th>شماره دسته</th>
                                    <th>بازه</th>
                                    <th>تعداد</th>
                                    <th>مبلغ کل</th>
                                    <th>ایجادکننده</th>
                                    <th>تاریخ</th>
                                    <th class="text-end">عملیات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($drafts as $b): ?>
                                    <tr>
                                        <td><code><?= fa_digits($b['batch_number']) ?></code></td>
                                        <td class="small"><?= jdate($b['period_from']) ?> — <?= jdate($b['period_to']) ?></td>
                                        <td><?= fa_digits((int) $b['item_count']) ?></td>
                                        <td><?= money($b['total_amount']) ?> ریال</td>
                                        <td class="small text-muted"><?= e($b['exporter_name'] ?? '—') ?></td>
                                        <td class="small text-muted"><?= jdate($b['exported_at'], 'Y/m/d H:i') ?></td>
                                        <td class="text-end">
                                            <a href="/finance/batches/<?= (int) $b['id'] ?>"
                                               class="btn btn-sm btn-primary">
                                                <i class="bi bi-arrow-left me-1"></i> باز کردن
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ═══════ رکوردهای بدون دسته ═══════ -->
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>
                    <i class="bi bi-inbox me-1 text-info"></i>
                    رکوردهای آماده‌ی ساخت دسته
                    <span class="badge bg-info text-dark ms-1"><?= fa_digits(count($records)) ?></span>
                </span>
                <a href="/finance/batches/preview" class="btn btn-sm btn-success">
                    <i class="bi bi-plus-lg me-1"></i> ساخت دسته جدید
                </a>
            </div>
            <div class="card-body">
                <div class="alert alert-info small mb-3">
                    این رکوردها تأیید شده‌اند ولی هنوز در هیچ دسته‌ای قرار نگرفته‌اند.
                    جمع کل: <strong><?= money($total) ?> ریال</strong>
                </div>

                <?php if (empty($records)): ?>
                    <p class="text-muted small mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        همه‌ی رکوردهای تأییدشده در دسته‌ها قرار گرفته‌اند.
                    </p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead>
                                <tr><th>تاریخ</th><th>کارمند</th><th>کد پرسنلی</th><th>رستوران</th><th>مبلغ</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($records as $r): ?>
                                    <tr>
                                        <td><?= jdate($r['visit_date']) ?></td>
                                        <td><?= e(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')) ?></td>
                                        <td><code><?= fa_digits($r['personnel_code'] ?? '—') ?></code></td>
                                        <td><?= e($r['restaurant_name'] ?? '—') ?></td>
                                        <td><?= money($r['amount_used']) ?> ریال</td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>