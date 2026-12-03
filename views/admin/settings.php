<?php
$s = $settings;
$p = $periods ?? ['data' => [], 'total' => 0];

$rawValidity = $s['letter_validity_enabled'] ?? true;
if (is_bool($rawValidity)) {
    $validityEnabled = $rawValidity;
} elseif (is_int($rawValidity)) {
    $validityEnabled = $rawValidity !== 0;
} else {
    $validityEnabled = in_array(strtolower((string) $rawValidity), ['1', 't', 'true', 'on', 'yes'], true);
}
$validityDays = (int) ($s['letter_validity_days'] ?? 15);
$currentTheme  = in_array($s['ui_theme'] ?? '', ['teal', 'navy', 'violet'], true) ? $s['ui_theme'] : 'teal';
?>

<style>
    #settings-form .tab-pane:not(.active) { display: none !important; }
    #settings-tabs { margin-bottom: .75rem !important; }
    #settings-form .tab-pane > .row:first-child,
    #settings-form .tab-pane > .d-flex:first-child,
    #settings-form .tab-pane > .alert:first-child { margin-top: 0 !important; }
    #settings-save-bar { margin-top: 1.25rem !important; padding-top: 1rem !important; }

    /* ═══ انتخاب تم ═══ */
    .theme-cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; }
    .theme-card {
        position: relative;
        border: 2px solid var(--border, #e5e7eb);
        border-radius: 12px;
        padding: 14px;
        cursor: pointer;
        transition: border-color .15s ease, box-shadow .15s ease;
        background: #fff;
    }
    .theme-card:hover { border-color: #cbd5e1; }
    .theme-card input { position: absolute; opacity: 0; pointer-events: none; }
    .theme-card.selected {
        border-color: var(--accent, #0e6e74);
        box-shadow: 0 0 0 3px var(--accent-softer, #f2f8f8);
    }
    .theme-card .swatches { display: flex; gap: 6px; margin-bottom: 10px; }
    .theme-card .swatches span {
        width: 26px; height: 26px; border-radius: 8px; display: inline-block;
    }
    .theme-card .theme-name { font-weight: 700; font-size: 13px; }
    .theme-card .theme-desc { font-size: 11px; color: var(--text-3, #8b95a3); margin-top: 2px; }
    .theme-card .check-badge {
        position: absolute; top: 10px; left: 10px;
        width: 22px; height: 22px; border-radius: 50%;
        background: var(--accent, #0e6e74); color: #fff;
        display: none; align-items: center; justify-content: center; font-size: 12px;
    }
    .theme-card.selected .check-badge { display: inline-flex; }

    #preview-frame {
        width: 100%;
        min-height: 700px;
        border: none;
        background: #f5f7fa;
        display: block;
    }
    #preview-loading {
        position: absolute;
        top: 10px;
        left: 10px;
        background: rgba(30, 41, 59, 0.9);
        color: #fff;
        padding: 6px 12px;
        border-radius: 6px;
        font-size: 12px;
        font-family: Vazirmatn, Tahoma, sans-serif;
        z-index: 10;
        display: none;
    }
    .preview-wrapper {
        position: relative;
        background: #f5f7fa;
    }

    /* ═══ جدول متغیرها ═══ */
    .variables-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }
    .variables-table th,
    .variables-table td {
        padding: 6px 10px;
        border: 1px solid #e2e8f0;
        text-align: right;
    }
    .variables-table th {
        background: #f8fafc;
        font-weight: 600;
        color: #475569;
        font-size: 11px;
    }
    .variables-table td code {
        background: #1e293b;
        color: #fbbf24;
        padding: 2px 6px;
        border-radius: 4px;
        font-size: 11px;
        display: inline-block;
        direction: ltr;
    }
    .variables-table tr:hover { background: #f8fafc; }
    .variables-table .group-row td {
        background: #eff6ff;
        color: #1e40af;
        font-weight: 600;
        padding: 5px 10px;
        font-size: 11px;
    }
</style>

<div class="card" style="max-width:950px;">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-gear me-1"></i> تنظیمات سامانه</span>
    </div>
    <div class="card-body">

        <!-- ═══════ تب‌ها ═══════ -->
        <ul class="nav nav-tabs mb-3" role="tablist" id="settings-tabs">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-business" type="button">
                    <i class="bi bi-building me-1"></i> عمومی
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-header" type="button">
                    <i class="bi bi-image me-1"></i> سربرگ
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-content" type="button">
                    <i class="bi bi-file-text me-1"></i> محتوای نامه
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-signature" type="button">
                    <i class="bi bi-pen me-1"></i> امضا
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-footer" type="button">
                    <i class="bi bi-bookmark me-1"></i> پاورقی
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-gaps" type="button">
                    <i class="bi bi-arrows-expand me-1"></i> فاصله‌گذاری چاپ
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-theme" type="button">
                    <i class="bi bi-palette me-1"></i> ظاهر
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-periods" type="button">
                    <i class="bi bi-calendar-range me-1"></i> دوره‌ها
                </button>
            </li>
        </ul>

        <div class="tab-content">

            <!-- ═══════ فرم تنظیمات (تب‌های ۱-۵) ═══════ -->
            <form method="POST" action="/admin/settings" enctype="multipart/form-data" id="settings-form">
                <?= csrf_field() ?>

                <!-- ═══ تب ۱: عمومی ═══ -->
                <div class="tab-pane fade show active" id="tab-business">
                    <div class="row g-3">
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
                    <div class="alert alert-info small mt-3 mb-0">
                        <i class="bi bi-info-circle me-1"></i>
                        برای تنظیم بازه و مبلغ هر دوره، به تب <strong>«دوره‌ها»</strong> بروید.
                    </div>
                </div>

                <!-- ═══ تب ۲: سربرگ ═══ -->
                <div class="tab-pane fade" id="tab-header">
                    <div class="row g-3">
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
                            <input type="text" name="letter_org_line1" value="<?= e($s['letter_org_line1'] ?? '') ?>"
                                   class="form-control" placeholder="دانشگاه آزاد اسلامی">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">خط دوم سازمان (واحد)</label>
                            <input type="text" name="letter_org_line2" value="<?= e($s['letter_org_line2'] ?? '') ?>"
                                   class="form-control" placeholder="واحد یزد">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">بسمه تعالی</label>
                            <input type="text" name="letter_bismillah" value="<?= e($s['letter_bismillah'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">مخاطب نامه</label>
                            <input type="text" name="letter_greeting" value="<?= e($s['letter_greeting'] ?? '') ?>"
                                   class="form-control" placeholder="مدیریت محترم رستوران">
                            <div class="form-text">نام رستوران به انتهای این متن اضافه می‌شود.</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">سلام</label>
                            <input type="text" name="letter_salaam" value="<?= e($s['letter_salaam'] ?? '') ?>" class="form-control">
                        </div>
                    </div>
                </div>

                <!-- ═══ تب ۳: محتوای نامه ═══ -->
                <div class="tab-pane fade" id="tab-content">

                    <!-- ═══ بخش مدت اعتبار ═══ -->
                    <div class="card bg-light border mb-3">
                        <div class="card-body py-3">
                            <h6 class="text-primary mb-3">
                                <i class="bi bi-clock-history me-1"></i> مدت اعتبار نامه
                            </h6>

                            <div class="form-check form-switch mb-2">
                                <input type="hidden" name="letter_validity_enabled" value="0">
                                <input class="form-check-input" type="checkbox" role="switch"
                                       name="letter_validity_enabled" value="1" id="letter_validity_enabled"
                                       <?= $validityEnabled ? 'checked' : '' ?>>
                                <label class="form-check-label" for="letter_validity_enabled">
                                    فعال باشد (جمله‌ی اعتبار در نامه درج شود)
                                </label>
                            </div>

                            <div class="row g-2 mt-1">
                                <div class="col-md-4">
                                    <label class="form-label small" for="letter_validity_days">مدت اعتبار (روز)</label>
                                    <input type="number" name="letter_validity_days" id="letter_validity_days"
                                           value="<?= (int) $validityDays ?>"
                                           class="form-control form-control-sm"
                                           min="1" max="365"
                                           <?= !$validityEnabled ? 'disabled' : '' ?>>
                                </div>
                            </div>

                            <div class="form-text mt-2">
                                <i class="bi bi-info-circle me-1"></i>
                                اگر فعال باشد، جمله‌ی اعتبار خودکار در ابتدای نکات درج می‌شود.
                            </div>
                        </div>
                    </div>

                    <!-- ═══ جدول متغیرها ═══ -->
                    <div class="card border mb-3">
                        <div class="card-header py-2">
                            <strong style="font-size:13px;">
                                <i class="bi bi-braces me-1"></i> متغیرهای قابل استفاده در متن
                            </strong>
                            <small class="text-muted ms-2">
                                این متغیرها هنگام صدور نامه به‌صورت خودکار جایگزین می‌شوند.
                            </small>
                        </div>
                        <div class="card-body p-0">
                            <table class="variables-table">
                                <thead>
                                    <tr>
                                        <th style="width:180px;">متغیر</th>
                                        <th>توضیح</th>
                                        <th style="width:180px;">نمونه خروجی</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- گروه: اطلاعات کارمند -->
                                    <tr class="group-row">
                                        <td colspan="3">
                                            <i class="bi bi-person me-1"></i> اطلاعات کارمند
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><code>{employee_name}</code></td>
                                        <td>نام و نام خانوادگی (بدون عنوان)</td>
                                        <td class="text-muted small">علی احمدی</td>
                                    </tr>
                                    <tr>
                                        <td><code>{employee_full_name}</code></td>
                                        <td><strong>نام و نام خانوادگی همراه با عنوان جنسیت</strong></td>
                                        <td class="text-muted small">آقای علی احمدی / خانم مریم رضایی</td>
                                    </tr>
                                    <tr>
                                        <td><code>{gender_title}</code></td>
                                        <td><strong>عنوان جنسیت</strong></td>
                                        <td class="text-muted small">آقای / خانم</td>
                                    </tr>
                                    <tr>
                                        <td><code>{gender}</code></td>
                                        <td><strong>کد جنسیت</strong></td>
                                        <td class="text-muted small">male / female</td>
                                    </tr>
                                    <tr>
                                        <td><code>{national_id}</code></td>
                                        <td>کد ملی</td>
                                        <td class="text-muted small">۰۴۹۹۳۷۰۸۹۹</td>
                                    </tr>
                                    <tr>
                                        <td><code>{personnel_code}</code></td>
                                        <td>کد ملی (همان national_id — برای سازگاری)</td>
                                        <td class="text-muted small">۰۴۹۹۳۷۰۸۹۹</td>
                                    </tr>
                                    <tr>
                                        <td><code>{family_count}</code></td>
                                        <td>تعداد افراد خانواده</td>
                                        <td class="text-muted small">۳</td>
                                    </tr>

                                    <!-- گروه: مالی -->
                                    <tr class="group-row">
                                        <td colspan="3">
                                            <i class="bi bi-cash-coin me-1"></i> مالی
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><code>{amount_per_person}</code></td>
                                        <td>نرخ هر نفر (ریال)</td>
                                        <td class="text-muted small">۱۰۰,۰۰۰</td>
                                    </tr>
                                    <tr>
                                        <td><code>{total_amount}</code></td>
                                        <td>مبلغ کل (نرخ × تعداد خانوار)</td>
                                        <td class="text-muted small">۳۰۰,۰۰۰</td>
                                    </tr>

                                    <!-- گروه: رستوران -->
                                    <tr class="group-row">
                                        <td colspan="3">
                                            <i class="bi bi-shop me-1"></i> رستوران
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><code>{restaurant_name}</code></td>
                                        <td>نام رستوران</td>
                                        <td class="text-muted small">رستوران نمونه</td>
                                    </tr>

                                    <!-- گروه: نامه -->
                                    <tr class="group-row">
                                        <td colspan="3">
                                            <i class="bi bi-file-earmark-text me-1"></i> نامه
                                        </td>
                                    </tr>
                                    <tr>
                                        <td><code>{letter_number}</code></td>
                                        <td>شماره نامه</td>
                                        <td class="text-muted small">۱۴۰۴/۰۰۴۳</td>
                                    </tr>
                                    <tr>
                                        <td><code>{letter_date}</code></td>
                                        <td>تاریخ صدور (شمسی)</td>
                                        <td class="text-muted small">۱۴۰۳/۰۵/۱۲</td>
                                    </tr>
                                    <tr>
                                        <td><code>{expire_date}</code></td>
                                        <td>تاریخ انقضا (اگر مدت اعتبار فعال باشد)</td>
                                        <td class="text-muted small">۱۴۰۳/۰۵/۲۷</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="card-footer small text-muted py-2">
                            <i class="bi bi-lightbulb me-1 text-warning"></i>
                            <strong>نمونه:</strong>
                            «احتراماً <code>{employee_full_name}</code> به کد ملی <code>{national_id}</code> از کارکنان این واحد دانشگاهی...»
                            →
                            «احتراماً آقای علی احمدی به کد ملی ۰۴۹۹۳۷۰۸۹۹ از کارکنان این واحد دانشگاهی...»
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">متن اصلی نامه</label>
                        <textarea name="letter_body_template" rows="5" class="form-control"><?= e($s['letter_body_template'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">نکات (هر خط یک مورد)</label>
                        <textarea name="letter_notes" rows="4" class="form-control"><?= e($s['letter_notes'] ?? '') ?></textarea>
                        <div class="form-text">
                            نکته‌ی «اعتبار» به‌طور خودکار در ابتدا اضافه می‌شود.
                        </div>
                    </div>
                </div>

                <!-- ═══ تب ۴: امضا ═══ -->
                <div class="tab-pane fade" id="tab-signature">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">نام</label>
                            <input type="text" name="letter_signature_name" value="<?= e($s['letter_signature_name'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">سمت</label>
                            <input type="text" name="letter_signature_title" value="<?= e($s['letter_signature_title'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">سازمان</label>
                            <input type="text" name="letter_signature_org" value="<?= e($s['letter_signature_org'] ?? '') ?>" class="form-control">
                        </div>
                    </div>
                </div>

                <!-- ═══ تب ۵: پاورقی ═══ -->
                <div class="tab-pane fade" id="tab-footer">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">آدرس</label>
                            <input type="text" name="letter_footer_address" value="<?= e($s['letter_footer_address'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">تلفن / فکس</label>
                            <input type="text" name="letter_footer_phone" value="<?= e($s['letter_footer_phone'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">وب‌سایت</label>
                            <input type="text" name="letter_footer_website" value="<?= e($s['letter_footer_website'] ?? '') ?>" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">ایمیل</label>
                            <input type="text" name="letter_footer_email" value="<?= e($s['letter_footer_email'] ?? '') ?>" class="form-control">
                        </div>
                    </div>
                </div>

                <!-- ═══ تب: فاصله‌گذاری چاپ نامه ═══ -->
                <div class="tab-pane fade" id="tab-gaps">
                    <div class="alert alert-info py-2 small">
                        <i class="bi bi-info-circle me-1"></i>
                        مقادیر به <strong>پیکسل</strong> هستند (بین ۰ تا ۳۰۰). تغییرات با «ذخیره تنظیمات» اعمال و در چاپ نامه لحاظ می‌شود؛
                        پیش‌نمایش زنده در همین صفحه نیز به‌روز می‌شود.
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">فاصلهٔ پس از سربرگ نامه</label>
                            <input type="number" name="letter_gap_header" min="0" max="300" step="2"
                                   value="<?= (int) ($s['letter_gap_header'] ?? 30) ?>" class="form-control">
                            <div class="form-text">فاصلهٔ بین سربرگ و متن/جدول نامه — پیش‌فرض: ۳۰</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">فاصلهٔ اضافی پس از جدول اطلاعات</label>
                            <input type="number" name="letter_gap_table" min="0" max="300" step="2"
                                   value="<?= (int) ($s['letter_gap_table'] ?? 0) ?>" class="form-control">
                            <div class="form-text">فاصلهٔ اضافی بین جدول مشخصات و بخش نکات — پیش‌فرض: ۰</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">فاصلهٔ پیش از امضای مدیرعامل</label>
                            <input type="number" name="letter_gap_signature" min="0" max="300" step="2"
                                   value="<?= (int) ($s['letter_gap_signature'] ?? 20) ?>" class="form-control">
                            <div class="form-text">فاصلهٔ بین متن نکات و بخش امضا — پیش‌فرض: ۲۰</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">فاصلهٔ امضا تا خطوط انتهایی</label>
                            <input type="number" name="letter_gap_bottom" min="0" max="300" step="2"
                                   value="<?= (int) ($s['letter_gap_bottom'] ?? 84) ?>" class="form-control">
                            <div class="form-text">فاصلهٔ بین امضا و خطوط «نام و نام خانوادگی / تاریخ مراجعه / امضا» — پیش‌فرض: ۸۴</div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="gaps-reset">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> بازگردانی مقادیر پیش‌فرض
                        </button>
                    </div>
                </div>

                <!-- ═══ تب: ظاهر (تم) ═══ -->
                <div class="tab-pane fade" id="tab-theme">
                    <div class="alert alert-info py-2 small">
                        <i class="bi bi-info-circle me-1"></i>
                        تم رنگی رابط کاربری را انتخاب کنید؛ بلافاصله پس از ذخیره، برای همهٔ کاربران اعمال می‌شود.
                    </div>
                    <div class="theme-cards">
                        <label class="theme-card <?= $currentTheme === 'teal' ? 'selected' : '' ?>">
                            <input type="radio" name="ui_theme" value="teal" <?= $currentTheme === 'teal' ? 'checked' : '' ?>>
                            <span class="check-badge"><i class="bi bi-check-lg"></i></span>
                            <div class="swatches">
                                <span style="background:#0e6e74;"></span>
                                <span style="background:#e7f2f3;"></span>
                                <span style="background:#f2f8f8;"></span>
                            </div>
                            <div class="theme-name">مینیمال فیروزه‌ای</div>
                            <div class="theme-desc">پیش‌فرض — روشن و آرام</div>
                        </label>
                        <label class="theme-card <?= $currentTheme === 'navy' ? 'selected' : '' ?>">
                            <input type="radio" name="ui_theme" value="navy" <?= $currentTheme === 'navy' ? 'checked' : '' ?>>
                            <span class="check-badge"><i class="bi bi-check-lg"></i></span>
                            <div class="swatches">
                                <span style="background:#1e4d8c;"></span>
                                <span style="background:#e8eef7;"></span>
                                <span style="background:#f2f6fb;"></span>
                            </div>
                            <div class="theme-name">کلاسیک سرمه‌ای</div>
                            <div class="theme-desc">رسمی و اداری</div>
                        </label>
                        <label class="theme-card <?= $currentTheme === 'violet' ? 'selected' : '' ?>">
                            <input type="radio" name="ui_theme" value="violet" <?= $currentTheme === 'violet' ? 'checked' : '' ?>>
                            <span class="check-badge"><i class="bi bi-check-lg"></i></span>
                            <div class="swatches">
                                <span style="background:#6d4aa8;"></span>
                                <span style="background:#efeaf8;"></span>
                                <span style="background:#f7f4fc;"></span>
                            </div>
                            <div class="theme-name">مدرن یاسی</div>
                            <div class="theme-desc">جدید و چشم‌نواز</div>
                        </label>
                    </div>
                </div>

                <!-- ═══ نوار ذخیره ═══ -->
                <div class="d-flex gap-2 border-top" id="settings-save-bar">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="bi bi-check-circle me-1"></i> ذخیره تنظیمات
                    </button>
                    <a href="/admin/settings" class="btn btn-outline-secondary btn-lg">انصراف</a>
                </div>
            </form>

            <!-- ═══════ تب ۶: دوره‌ها ═══════ -->
            <div class="tab-pane fade" id="tab-periods">

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="small text-muted">
                        <i class="bi bi-info-circle me-1"></i>
                        دوره‌ای که امروز بین <strong>تاریخ شروع</strong> و <strong>تاریخ پایان</strong> آن باشد، فعال است.
                    </div>
                    <a href="/admin/periods/create" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg me-1"></i> افزودن دوره جدید
                    </a>
                </div>

                <?php if ($activePeriod): ?>
                    <div class="alert alert-success d-flex align-items-center mb-3">
                        <i class="bi bi-check-circle-fill me-2" style="font-size:20px;"></i>
                        <div>
                            <strong>دوره‌ی فعال:</strong> <?= e($activePeriod['title']) ?>
                            <br>
                            <span class="small">
                                از <?= jdate($activePeriod['start_date']) ?>
                                تا <?= jdate($activePeriod['end_date']) ?>
                                &nbsp;|&nbsp;
                                نرخ هر نفر: <strong><?= money($activePeriod['amount_per_person']) ?> ریال</strong>
                            </span>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning d-flex align-items-center mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-2" style="font-size:20px;"></i>
                        <div>
                            <strong>هیچ دوره‌ی فعالی وجود ندارد.</strong>
                            <br>
                            <span class="small">تا زمانی که دوره‌ای در بازه‌ی امروز تعریف نشود، صدور نامه ممکن نیست.</span>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (empty($p['data'])): ?>
                    <div class="alert alert-info mb-0">
                        هنوز دوره‌ای تعریف نشده است.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead style="background:#f8fafc;">
                                <tr>
                                    <th>عنوان</th>
                                    <th>از تاریخ</th>
                                    <th>تا تاریخ</th>
                                    <th>نرخ هر نفر</th>
                                    <th>وضعیت</th>
                                    <th class="text-end">عملیات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($p['data'] as $per): ?>
                                    <?php $status = $per['computed_status']; ?>
                                    <tr>
                                        <td><strong><?= e($per['title']) ?></strong></td>
                                        <td><?= jdate($per['start_date']) ?></td>
                                        <td><?= jdate($per['end_date']) ?></td>
                                        <td><?= money($per['amount_per_person']) ?> ریال</td>
                                        <td>
                                            <span class="badge bg-<?= \App\Models\Period::statusColor($status) ?>">
                                                <?= e(\App\Models\Period::statusLabel($status)) ?>
                                            </span>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <a href="/admin/periods/<?= (int) $per['id'] ?>/edit"
                                               class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-pencil me-1"></i> ویرایش
                                            </a>
                                            <form method="POST" action="/admin/periods/<?= (int) $per['id'] ?>/delete"
                                                  class="d-inline"
                                                  onsubmit="return confirm('این دوره حذف شود؟')">
                                                <?= csrf_field() ?>
                                                <button class="btn btn-sm btn-outline-danger">
                                                    <i class="bi bi-x-lg me-1"></i> حذف
                                                </button>
                                            </form>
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
</div>

<!-- ═══════════════════════════════════════════════════════ -->
<!-- پیش‌نمایش نامه                                          -->
<!-- ═══════════════════════════════════════════════════════ -->
<div class="card mt-3" style="max-width:950px;">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-eye me-1"></i> پیش‌نمایش نامه</span>
        <span class="small text-muted">
            <i class="bi bi-info-circle me-1"></i>
            با تغییر هر فیلد، پیش‌نمایش به‌صورت خودکار به‌روز می‌شود
        </span>
    </div>
    <div class="card-body p-0 preview-wrapper">
        <div id="preview-loading">
            <i class="bi bi-arrow-clockwise"></i> در حال به‌روزرسانی...
        </div>
        <iframe id="preview-frame"
                src="/admin/settings/letter-preview"
                title="پیش‌نمایش نامه"></iframe>
    </div>
</div>

<script>
(function () {
    function activateTabFromHash() {
        var hash = window.location.hash;
        if (!hash) return;
        var btn = document.querySelector('[data-bs-target="' + hash + '"]');
        if (btn) {
            try { new bootstrap.Tab(btn).show(); } catch (e) {}
        }
    }

    function setupTabVisibility() {
        var saveBar = document.getElementById('settings-save-bar');
        if (!saveBar) return;

        document.querySelectorAll('#settings-tabs [data-bs-toggle="tab"]').forEach(function (el) {
            el.addEventListener('shown.bs.tab', function (e) {
                var target = e.target.getAttribute('data-bs-target');
                saveBar.style.display = (target === '#tab-periods') ? 'none' : 'flex';
            });
        });
    }

    function setupValidityToggle() {
        var cb = document.getElementById('letter_validity_enabled');
        var days = document.getElementById('letter_validity_days');
        if (!cb || !days) return;

        cb.addEventListener('change', function () {
            days.disabled = !cb.checked;
            if (cb.checked && (!days.value || parseInt(days.value) < 1)) {
                days.value = 15;
            }
            updatePreview();
        });
    }

    var iframe = document.getElementById('preview-frame');
    var form = document.getElementById('settings-form');
    var loader = document.getElementById('preview-loading');
    var timer = null;
    var lastQuery = '';

    function buildQuery() {
        if (!form) return '';

        var params = new URLSearchParams();
        var formData = new FormData(form);

        for (var pair of formData.entries()) {
            var key = pair[0];
            if (key.startsWith('_')) continue;
            if (key === 'logo') continue;
            params.append(key, pair[1]);
        }

        return params.toString();
    }

    function updatePreview() {
        if (!iframe) return;

        clearTimeout(timer);
        timer = setTimeout(function () {
            var query = buildQuery();
            if (query === lastQuery) return;
            lastQuery = query;

            if (loader) loader.style.display = 'inline-block';

            iframe.src = '/admin/settings/letter-preview?' + query;
        }, 400);
    }

    if (form) {
        // انتخاب تم: هایلایت کارت
        document.querySelectorAll('.theme-card input').forEach(function (input) {
            input.addEventListener('change', function () {
                document.querySelectorAll('.theme-card').forEach(function (card) {
                    card.classList.toggle('selected', card.contains(input) && input.checked);
                });
            });
        });
        // بازگردانی فاصله‌ها به پیش‌فرض
        var gapsReset = document.getElementById('gaps-reset');
        if (gapsReset) {
            gapsReset.addEventListener('click', function () {
                var defaults = { letter_gap_header: 30, letter_gap_table: 0, letter_gap_signature: 20, letter_gap_bottom: 84 };
                Object.keys(defaults).forEach(function (name) {
                    var el = form.querySelector('[name="' + name + '"]');
                    if (el) el.value = defaults[name];
                });
                updatePreview();
            });
        }

        form.addEventListener('input', updatePreview);
        form.addEventListener('change', updatePreview);
    }

    if (iframe) {
        iframe.addEventListener('load', function () {
            if (loader) loader.style.display = 'none';
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        activateTabFromHash();
        setupTabVisibility();
        setupValidityToggle();
        window.addEventListener('hashchange', activateTabFromHash);
    });
})();
</script>