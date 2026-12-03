<div class="card">
    <div class="card-header"><i class="bi bi-person-x me-1"></i> کارمندان بدون نامه در بازه</div>
    <div class="card-body">
        <form method="GET" class="row g-2 mb-3">
            <div class="col-md-3">
                <label class="form-label small">بازه (روز)</label>
                <input type="number" name="days" value="<?= (int) $days ?>" min="1" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 align-self-end">
                <button class="btn btn-sm btn-dark w-100">نمایش</button>
            </div>
        </form>

        <div class="alert alert-info small">
            <strong><?= fa_digits(count($employees)) ?></strong> کارمند در <?= fa_digits($days) ?> روز گذشته نامه نگرفته‌اند.
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th>#</th><th>نام</th><th>کد ملی</th><th>واحد</th>
                        <th>خانواده</th><th>آخرین نامه</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($employees)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">
                            همه‌ی کارمندان در این بازه نامه گرفته‌اند.
                        </td></tr>
                    <?php else: ?>
                        <?php foreach ($employees as $i => $e): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= e($e['first_name'] . ' ' . $e['last_name']) ?></td>
                                <td class="text-muted small"><?= e(\App\NationalId::mask($e['national_id'])) ?></td>
                                <td><?= e($e['department'] ?? '—') ?></td>
                                <td><?= fa_digits($e['family_count']) ?></td>
                                <td class="small">
                                    <?= $e['last_letter_date'] ? jdate($e['last_letter_date']) : '<span class="text-danger">هرگز</span>' ?>
                                </td>
                                <td>
                                    <a href="/hr/letters/create?employee_id=<?= (int) $e['id'] ?>"
                                       class="btn btn-sm btn-outline-primary">صدور</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>