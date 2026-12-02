<div class="card">
    <div class="card-header"><i class="bi bi-search me-1"></i> پیش‌نمایش رکوردهای آماده</div>
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-3">
                <label class="form-label small">از تاریخ</label>
                <input type="text" name="from" value="<?= e($from) ?>"
                       class="form-control form-control-sm datepicker">
            </div>
            <div class="col-md-3">
                <label class="form-label small">تا تاریخ</label>
                <input type="text" name="to" value="<?= e($to) ?>"
                       class="form-control form-control-sm datepicker">
            </div>
            <div class="col-md-3">
                <label class="form-label small">رستوران</label>
                <select name="restaurant_id" class="form-select form-select-sm">
                    <option value="">همه رستوران‌ها</option>
                    <?php foreach ($restaurants as $r): ?>
                        <option value="<?= (int) $r['id'] ?>"
                            <?= (string) ($selectedRestaurant ?? '') === (string) $r['id'] ? 'selected' : '' ?>>
                            <?= e($r['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 align-self-end">
                <button class="btn btn-sm btn-dark w-100">پیش‌نمایش</button>
            </div>
        </form>

        <?php if (!empty($preview['error'])): ?>
            <div class="alert alert-warning"><?= e($preview['error']) ?></div>
        <?php else: ?>
            <div class="alert alert-info small">
                <strong><?= fa_digits(count($preview['records'])) ?></strong> رکورد در این بازه آماده ارسال است.
                جمع کل: <strong><?= money($preview['total']) ?> ریال</strong>
                <?php if (!empty($selectedRestaurant)): ?>
                    <?php
                    $selName = '';
                    foreach ($restaurants as $r) {
                        if ((string)$r['id'] === (string)$selectedRestaurant) { $selName = $r['name']; break; }
                    }
                    ?>
                    <br>فیلتر رستوران: <strong><?= e($selName) ?></strong>
                <?php endif; ?>
            </div>

            <?php if (!empty($preview['records'])): ?>
                <div class="table-responsive" style="max-height:400px; overflow-y:auto;">
                    <table class="table table-sm table-hover">
                        <thead><tr>
                            <th>تاریخ</th><th>کارمند</th><th>کد پرسنلی</th>
                            <th>رستوران</th><th>مبلغ</th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($preview['records'] as $r): ?>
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

                <form method="POST" action="/finance/batches" class="mt-3"
                      onsubmit="return confirm('دسته ساخته شود؟ رکوردها از دسترس خارج می‌شوند.')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="period_from" value="<?= e($from) ?>">
                    <input type="hidden" name="period_to" value="<?= e($to) ?>">
                    <?php if (!empty($selectedRestaurant)): ?>
                        <input type="hidden" name="restaurant_id" value="<?= (int) $selectedRestaurant ?>">
                    <?php endif; ?>
                    <div class="mb-2">
                        <label class="form-label small">توضیحات</label>
                        <input type="text" name="note" class="form-control form-control-sm">
                    </div>
                    <button class="btn btn-success"><i class="bi bi-check-circle me-1"></i> ایجاد دسته مالی</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>