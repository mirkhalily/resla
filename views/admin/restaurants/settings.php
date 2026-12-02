<?php
$s = $settings;
?>
<div class="card" style="max-width:950px;">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-gear me-1"></i> تنظیمات سامانه</span>
        <a href="/admin/settings/letter-preview" target="_blank" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-eye me-1"></i> پیش‌نمایش نامه
        </a>
    </div>
    <div class="card-body">
        <form method="POST" action="/admin/settings" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <!-- ══════════════════════════════════════════════ -->
            <h6 class="text-primary mb-3">📊 تنظیمات کسب‌وکار</h6>
            <div class="alert alert-warning small">
                <i class="bi bi-exclamation-triangle me-1"></i>
                تغییر نرخ فقط روی <strong>نامه‌های جدید</strong> اثر می‌گذارد. نامه‌های صادرشده دست‌نخورده می‌مانند.
            </div>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label">بازه مجاز (روز) <span class="text-danger">*</span></label>
                    <input type="number" name="period_days" min="1" max="3650"
                           value="<?= (int) $s['period_days'] ?>" class="form-control" required>
                    <div class="form-text">معمولاً ۱۸۰ روز (۶ ماه)</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">نرخ هر نفر (ریال) <span class="text-danger">*</span></label>
                    <input type="number" name="default_amount_per_person" min="0"
                           value="<?= (int) $s['default_amount_per_person'] ?>" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">نام دانشگاه <span class="text-danger">*</span></label>
                    <input type="text" name="university_name" value="<?= e($s['university_name']) ?>"
                           class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">پیشوند شماره نامه</label>
                    <input type="text" name="letter_serial_prefix"
                           value="<?= e($s['letter_serial_prefix'] ?? '') ?>"
                           class="form-control" placeholder="مثلاً REF">
                </div>
            </div>

            <hr class="my-4">

            <!-- ══════════════════════════════════════════════ -->
            <h6 class="text-primary mb-3">📄 سربرگ نامه</h6>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label">لوگو (PNG/JPG/SVG — حداکثر ۲MB)</label>
                    <input type="file" name="logo" accept="image/png,image/jpeg,image/svg+xml,image/webp" class="form-control">
                    <?php if (!empty($s['letter_logo_path']) && file_exists(__DIR__ . '/../../' . $s['letter_logo_path'])): ?>
                        <div class="mt-2 p-2 border rounded d-inline-block">
                            <img src="/<?= e($s['letter_logo_path']) ?>" style="max-height:70px;" alt="لوگو">
                        </div>
                    <?php else: ?>
                        <div class="form-text">لوگویی آپلود نشده است.</div>
                    <?php endif; ?>
                </div>
                <div class="col-md-4">
                    <label class="form-label">خط اول سازمان</label>
                    <input type="text" name="letter_org_line1"
                           value="<?= e($s['letter_org_line1'] ?? '') ?>" class="form-control"
                           placeholder="دانشگاه آزاد اسلامی">
                </div>
                <div class="col-md-4">
                    <label class="form-label">خط دوم سازمان (واحد)</label>
                    <input type="text" name="letter_org_line2"
                           value="<?= e($s['letter_org_line2'] ?? '') ?>" class="form-control"
                           placeholder="واحد یزد">
                </div>
                <div class="col-md-4">
                    <label class="form-label">بسمه تعالی</label>
                    <input type="text" name="letter_bismillah"
                           value="<?= e($s['letter_bismillah'] ?? '') ?>" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">مخاطب نامه</label>
                    <input type="text" name="letter_greeting"
                           value="<?= e($s['letter_greeting'] ?? '') ?>" class="form-control"
                           placeholder="مدیریت محترم رستوران">
                    <div class="form-text">نام رستوران به انتهای این متن اضافه می‌شود.</div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">سلام</label>
                    <input type="text" name="letter_salaam"
                           value="<?= e($s['letter_salaam'] ?? '') ?>" class="form-control">
                </div>
            </div>

            <hr class="my-4">

            <!-- ══════════════════════════════════════════════ -->
            <h6 class="text-primary mb-3">📝 متن نامه</h6>
            <div class="alert alert-info small">
                <strong>متغیرهای قابل استفاده در متن:</strong><br>
                <code>{employee_name}</code> — نام کارمند &nbsp;|&nbsp;
                <code>{personnel_code}</code> — کد پرسنلی &nbsp;|&nbsp;
                <code>{national_id}</code> — کد ملی &nbsp;|&nbsp;
                <code>{family_count}</code> — تعداد نفرات &nbsp;|&nbsp;
                <code>{amount_per_person}</code> — نرخ هر نفر &nbsp;|&nbsp;
                <code>{total_amount}</code> — مبلغ کل &nbsp;|&nbsp;
                <code>{restaurant_name}</code> — نام رستوران &nbsp;|&nbsp;
                <code>{letter_number}</code> — شماره نامه &nbsp;|&nbsp;
                <code>{letter_date}</code> — تاریخ
            </div>
            <div class="mb-3">
                <label class="form-label">متن اصلی نامه</label>
                <textarea name="letter_body_template" rows="5" class="form-control"><?= e($s['letter_body_template'] ?? '') ?></textarea>
            </div>
            <div class="mb-3">
                <label class="form-label">نکات (هر خط یک مورد)</label>
                <textarea name="letter_notes" rows="4" class="form-control"><?= e($s['letter_notes'] ?? '') ?></textarea>
            </div>

            <hr class="my-4">

            <!-- ══════════════════════════════════════════════ -->
            <h6 class="text-primary mb-3">✍️ امضاکننده</h6>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label">نام</label>
                    <input type="text" name="letter_signature_name"
                           value="<?= e($s['letter_signature_name'] ?? '') ?>" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">سمت</label>
                    <input type="text" name="letter_signature_title"
                           value="<?= e($s['letter_signature_title'] ?? '') ?>" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">سازمان</label>
                    <input type="text" name="letter_signature_org"
                           value="<?= e($s['letter_signature_org'] ?? '') ?>" class="form-control">
                </div>
            </div>

            <hr class="my-4">

            <!-- ══════════════════════════════════════════════ -->
            <h6 class="text-primary mb-3">📮 پاورقی نامه</h6>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label">آدرس</label>
                    <input type="text" name="letter_footer_address"
                           value="<?= e($s['letter_footer_address'] ?? '') ?>" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">تلفن / فکس</label>
                    <input type="text" name="letter_footer_phone"
                           value="<?= e($s['letter_footer_phone'] ?? '') ?>" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">وب‌سایت</label>
                    <input type="text" name="letter_footer_website"
                           value="<?= e($s['letter_footer_website'] ?? '') ?>" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">ایمیل</label>
                    <input type="text" name="letter_footer_email"
                           value="<?= e($s['letter_footer_email'] ?? '') ?>" class="form-control">
                </div>
            </div>

            <div class="d-flex gap-2">
                <button class="btn btn-primary btn-lg">💾 ذخیره تنظیمات</button>
                <a href="/admin/settings" class="btn btn-outline-secondary btn-lg">انصراف</a>
            </div>
        </form>
    </div>
</div>