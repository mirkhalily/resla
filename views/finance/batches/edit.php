<div class="card">
    <div class="card-header d-flex justify-content-between">
        <span><i class="bi bi-pencil me-1"></i> ویرایش دسته‌ی <code><?= fa_digits($batch['batch_number']) ?></code></span>
        <a href="/finance/batches/<?= (int) $batch['id'] ?>" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-right me-1"></i> بازگشت
        </a>
    </div>
    <div class="card-body">
        <div class="alert alert-info small">
            <i class="bi bi-info-circle me-1"></i>
            با تیک‌زدن هر رکورد و ذخیره، آن رکورد از دسته حذف و آزاد می‌شود. قابل بازگشت به دسته‌ی دیگر.
        </div>

        <form method="POST" action="/finance/batches/<?= (int) $batch['id'] ?>/edit">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label">توضیحات</label>
                <input type="text" name="note" value="<?= e($batch['note'] ?? '') ?>" class="form-control">
            </div>

            <h6 class="text-primary mt-4">رکوردهای این دسته (<?= fa_digits((int) $batch['item_count']) ?>)</h6>
            <?php if (empty($batch['items'])): ?>
                <div class="alert alert-warning">این دسته هیچ رکوردی ندارد.</div>
            <?php else: ?>
                <div class="table-responsive" style="max-height:400px; overflow-y:auto;">
                    <table class="table table-sm table-hover">
                        <thead style="background:#f8fafc;">
                            <tr>
                                <th style="width:40px;">
                                    <input type="checkbox" id="select-all" class="form-check-input">
                                </th>
                                <th>کارمند</th>
                                <th>کد ملی</th>
                                <th>رستوران</th>
                                <th>مبلغ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($batch['items'] as $item): ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="remove_items[]"
                                               value="<?= (int) $item['id'] ?>" class="form-check-input remove-item">
                                    </td>
                                    <td><?= e($item['employee_name_snapshot']) ?></td>
                                    <td class="small text-muted"><?= e(\App\NationalId::mask($item['national_id_snapshot'])) ?></td>
                                    <td><?= e($item['restaurant_name_snapshot']) ?></td>
                                    <td><?= money($item['amount_snapshot']) ?> ریال</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="alert alert-warning small mt-2">
                    <strong>توجه:</strong> با ذخیره، رکوردهای تیک‌خورده از این دسته حذف می‌شوند.
                </div>
            <?php endif; ?>

            <div class="d-flex gap-2 mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle me-1"></i> ذخیره تغییرات
                </button>
                <a href="/finance/batches/<?= (int) $batch['id'] ?>" class="btn btn-outline-secondary">انصراف</a>
            </div>
        </form>
    </div>
</div>

<script>
document.getElementById('select-all')?.addEventListener('change', function () {
    document.querySelectorAll('.remove-item').forEach(function (cb) {
        cb.checked = this.checked;
    }, this);
});
</script>