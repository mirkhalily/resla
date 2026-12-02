<?php
$selectedEmployee = $employee ?? null;
$periodError = $error ?? null;

$employeeName   = $selectedEmployee
    ? trim(($selectedEmployee['first_name'] ?? '') . ' ' . ($selectedEmployee['last_name'] ?? ''))
    : '';
$employeeId     = $selectedEmployee ? (int) $selectedEmployee['id'] : 0;
$employeeCode   = $selectedEmployee['personnel_code'] ?? '—';
$employeeNid    = $selectedEmployee['national_id'] ?? '—';
$employeeFamily = $selectedEmployee ? (int) $selectedEmployee['family_count'] : 0;

$old = $_SESSION['_old'] ?? [];
unset($_SESSION['_old']);
$oldRestaurantId = $old['restaurant_id'] ?? null;
?>

<div class="card" style="max-width:800px;">
    <div class="card-header">
        <i class="bi bi-file-earmark-plus me-1"></i> صدور معرفی‌نامه
    </div>
    <div class="card-body">

        <?php if ($periodError): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle me-1"></i>
                <?= e($periodError) ?>
                <hr class="my-2">
                <a href="/hr/search" class="alert-link">
                    <i class="bi bi-arrow-right"></i> بازگشت به جستجو
                </a>
            </div>
        <?php endif; ?>

        <form method="POST" action="/hr/letters" id="letter-form">
            <?= csrf_field() ?>

            <?php if ($selectedEmployee && !$periodError): ?>
                <div class="card mb-3" style="background:#f0f9ff; border:1px solid #bfdbfe;">
                    <div class="card-body py-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <i class="bi bi-person-check-fill text-primary" style="font-size:20px;"></i>
                                    <strong style="font-size:16px;"><?= e($employeeName) ?></strong>
                                </div>
                                <div class="small text-muted">
                                    کد پرسنلی: <code><?= e($employeeCode) ?></code>
                                    &nbsp;|&nbsp;
                                    کد ملی: <code><?= e(\App\NationalId::mask($employeeNid)) ?></code>
                                    &nbsp;|&nbsp;
                                    خانوار: <strong><?= fa_digits($employeeFamily) ?> نفر</strong>
                                </div>
                            </div>
                            <a href="/hr/search" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-arrow-repeat me-1"></i> تغییر
                            </a>
                        </div>
                    </div>
                </div>
                <input type="hidden" name="employee_id" value="<?= $employeeId ?>">

            <?php elseif (!$periodError): ?>
                <div class="mb-3">
                    <label class="form-label">جستجوی کارمند <span class="text-danger">*</span></label>
                    <input type="text" id="emp-search" class="form-control"
                           placeholder="نام، کد ملی یا کد پرسنلی"
                           value="<?= e($old['_emp_name'] ?? '') ?>">
                    <div id="emp-results" class="list-group mt-2"></div>
                    <input type="hidden" name="employee_id" id="employee_id"
                           value="<?= e($old['employee_id'] ?? '') ?>">
                    <div class="form-text">حداقل ۲ کاراکتر وارد کنید.</div>
                </div>
            <?php endif; ?>

            <div class="mb-3">
                <label class="form-label">رستوران <span class="text-danger">*</span></label>
                <select name="restaurant_id" class="form-select" required <?= $periodError ? 'disabled' : '' ?>>
                    <option value="">— انتخاب رستوران —</option>
                    <?php foreach ($restaurants as $r): ?>
                        <option value="<?= (int) $r['id'] ?>"
                            <?= $oldRestaurantId == $r['id'] ? 'selected' : '' ?>>
                            <?= e($r['name']) ?><?= $r['phone'] ? ' — ' . e($r['phone']) : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label">توضیحات</label>
                <textarea name="note" rows="2" class="form-control"
                          <?= $periodError ? 'disabled' : '' ?>><?= e($old['note'] ?? '') ?></textarea>
            </div>

            <div class="d-flex gap-2">
                <?php if (!$periodError): ?>
                    <button class="btn btn-primary" type="submit">
                        <i class="bi bi-check-circle me-1"></i> ثبت و پیش‌نمایش
                    </button>
                <?php endif; ?>
                <a href="/hr/search" class="btn btn-outline-secondary">انصراف</a>
            </div>
        </form>
    </div>
</div>

<?php if (!$selectedEmployee && !$periodError): ?>
<script>
window.SEARCH_URL = '/hr/search/query';
window.LETTER_CREATE_MODE = true;
</script>
<?php endif; ?>