<?php
namespace App\Controllers\Admin;

use App\Auth;
use App\AuditLog;
use App\Csrf;
use App\Flash;
use App\Models\Period;
use App\Models\Setting;
use App\Validator;

class SettingController
{
    public function edit(): void
    {
        view_layout('app', 'admin.settings', [
            'settings'     => Setting::get(),
            'periods'      => Period::allWithStatus(1),
            'activePeriod' => Period::active(),
            'title'        => 'تنظیمات سامانه',
        ]);
    }

    public function update(): void
    {
        Csrf::check();

        $v = Validator::make($_POST);
        $v->required('university_name', 'نام دانشگاه')
          ->max('university_name', 255, 'نام دانشگاه')
          ->max('letter_serial_prefix', 20, 'پیشوند شماره');

        if ($v->fails()) {
            foreach ($v->errors() as $err) Flash::error($err);
            redirect('/admin/settings');
        }

        $validityEnabled = !empty($_POST['letter_validity_enabled']);
        $validityDays    = (int) ($_POST['letter_validity_days'] ?? 15);

        if ($validityDays < 0 || $validityDays > 365) {
            Flash::error('مدت اعتبار باید بین ۰ تا ۳۶۵ روز باشد.');
            redirect('/admin/settings');
        }
        if ($validityEnabled && $validityDays < 1) {
            Flash::error('برای فعال بودن اعتبار، تعداد روز باید حداقل ۱ باشد.');
            redirect('/admin/settings');
        }

        $data = $v->validated();
        $old  = Setting::get();

        $logoPath = $old['letter_logo_path'] ?? null;

        if (!empty($_FILES['logo']['name']) && ($_FILES['logo']['error'] ?? 1) === UPLOAD_ERR_OK) {
            $file = $_FILES['logo'];
            $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowedExt  = ['png', 'jpg', 'jpeg', 'svg', 'webp'];
            $allowedMime = ['image/png', 'image/jpeg', 'image/svg+xml', 'image/webp'];

            $mime = null;
            if (function_exists('mime_content_type')) {
                $mime = @mime_content_type($file['tmp_name']);
            }

            if (!in_array($ext, $allowedExt, true)) {
                Flash::warning('فرمت لوگو باید PNG، JPG، WEBP یا SVG باشد.');
            } elseif ($mime && !in_array($mime, $allowedMime, true)) {
                Flash::warning('فایل تصویر معتبر نیست.');
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                Flash::warning('حجم لوگو نباید بیش از ۲ مگابایت باشد.');
            } else {
                $logoDir = __DIR__ . '/../../../uploads/logo';
                if (!is_dir($logoDir)) @mkdir($logoDir, 0775, true);

                if (!is_writable($logoDir)) {
                    Flash::error('پوشه‌ی uploads/logo قابل نوشتن نیست.');
                } else {
                    $filename = 'logo-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
                    $target   = $logoDir . '/' . $filename;

                    if (move_uploaded_file($file['tmp_name'], $target)) {
                        @chmod($target, 0644);
                        if (!empty($old['letter_logo_path'])) {
                            $oldFile = __DIR__ . '/../../../' . $old['letter_logo_path'];
                            if (is_file($oldFile)) @unlink($oldFile);
                        }
                        $logoPath = 'uploads/logo/' . $filename;
                        Flash::success('لوگو آپلود شد.');
                    } else {
                        Flash::error('خطا در ذخیره‌ی فایل.');
                    }
                }
            }
        }

        // ⚡ تم رابط کاربری + فاصله‌گذاری چاپ نامه
        $uiTheme = (string) ($_POST['ui_theme'] ?? 'teal');
        if (!in_array($uiTheme, ['teal', 'navy', 'violet'], true)) {
            $uiTheme = 'teal';
        }
        $gap = static function (string $key, int $default): int {
            $v = (int) ($_POST[$key] ?? $default);
            return max(0, min(300, $v));
        };

        $updateData = [
            'ui_theme'                  => $uiTheme,
            'letter_gap_header'         => $gap('letter_gap_header', 30),
            'letter_gap_table'          => $gap('letter_gap_table', 0),
            'letter_gap_signature'      => $gap('letter_gap_signature', 20),
            'letter_gap_bottom'         => $gap('letter_gap_bottom', 84),
            'university_name'           => trim($data['university_name']),
            'letterhead_text'           => trim((string) ($data['letterhead_text'] ?? '')) ?: null,
            'letter_serial_prefix'      => trim((string) ($data['letter_serial_prefix'] ?? '')),
            'letter_logo_path'          => $logoPath,
            'letter_org_line1'          => trim((string) ($data['letter_org_line1'] ?? '')),
            'letter_org_line2'          => trim((string) ($data['letter_org_line2'] ?? '')),
            'letter_bismillah'          => trim((string) ($data['letter_bismillah'] ?? '')),
            'letter_greeting'           => trim((string) ($data['letter_greeting'] ?? '')),
            'letter_salaam'             => trim((string) ($data['letter_salaam'] ?? '')),
            'letter_body_template'      => trim((string) ($data['letter_body_template'] ?? '')),
            'letter_notes'              => trim((string) ($data['letter_notes'] ?? '')),
            'letter_signature_name'     => trim((string) ($data['letter_signature_name'] ?? '')),
            'letter_signature_title'    => trim((string) ($data['letter_signature_title'] ?? '')),
            'letter_signature_org'      => trim((string) ($data['letter_signature_org'] ?? '')),
            'letter_footer_address'     => trim((string) ($data['letter_footer_address'] ?? '')),
            'letter_footer_phone'       => trim((string) ($data['letter_footer_phone'] ?? '')),
            'letter_footer_website'     => trim((string) ($data['letter_footer_website'] ?? '')),
            'letter_footer_email'       => trim((string) ($data['letter_footer_email'] ?? '')),
            'letter_validity_enabled'   => $validityEnabled ? 'true' : 'false',
            'letter_validity_days'      => $validityDays,
        ];

        Setting::updateSettings($updateData, Auth::user()['id']);

        AuditLog::record(
            'settings.updated', 'Setting', 1, $old, $updateData,
            'success', 'تغییر تنظیمات سامانه'
        );

        Flash::success('تنظیمات ذخیره شد.');
        redirect('/admin/settings');
    }

    /**
     * پیش‌نمایش نامه — پشتیبانی از مقادیر GET برای Live Update
     */
    public function letterPreview(): void
    {
        $stored = Setting::get();
        $active = Period::active();

        // ═══════ خواندن مقادیر از GET با fallback به DB ═══════
        $g = function (string $key, mixed $default = null) use ($stored): mixed {
            if (isset($_GET[$key])) {
                return $_GET[$key];
            }
            return $stored[$key] ?? $default;
        };

        $settingsPreview = [
            'university_name'         => (string) $g('university_name', 'دانشگاه'),
            'letter_org_line1'        => (string) $g('letter_org_line1', ''),
            'letter_org_line2'        => (string) $g('letter_org_line2', ''),
            'letter_bismillah'        => (string) $g('letter_bismillah', 'بسمه تعالی'),
            'letter_greeting'         => (string) $g('letter_greeting', 'مدیریت محترم رستوران'),
            'letter_salaam'           => (string) $g('letter_salaam', 'سلام علیکم'),
            'letter_body_template'    => (string) $g('letter_body_template', ''),
            'letter_notes'            => (string) $g('letter_notes', ''),
            'letter_signature_name'   => (string) $g('letter_signature_name', ''),
            'letter_signature_title'  => (string) $g('letter_signature_title', ''),
            'letter_signature_org'    => (string) $g('letter_signature_org', ''),
            'letter_footer_address'   => (string) $g('letter_footer_address', ''),
            'letter_footer_phone'     => (string) $g('letter_footer_phone', ''),
            'letter_footer_website'   => (string) $g('letter_footer_website', ''),
            'letter_footer_email'     => (string) $g('letter_footer_email', ''),
            'letter_validity_enabled' => (int) $g('letter_validity_enabled', 1),
            'letter_validity_days'    => (int) $g('letter_validity_days', 15),
            'letter_logo_path'        => $stored['letter_logo_path'] ?? null,
            'letter_gap_header'       => max(0, min(300, (int) $g('letter_gap_header', 30))),
            'letter_gap_table'        => max(0, min(300, (int) $g('letter_gap_table', 0))),
            'letter_gap_signature'    => max(0, min(300, (int) $g('letter_gap_signature', 20))),
            'letter_gap_bottom'       => max(0, min(300, (int) $g('letter_gap_bottom', 84))),
        ];

        $sampleAmount = (int) ($active['amount_per_person'] ?? $stored['default_amount_per_person'] ?? 100000);
        $sampleFamily = 3;

        $letter = [
            'id'                         => 0,
            'letter_number'              => '1404/9999',
            'issue_date'                 => date('Y-m-d H:i:s'),
            'employee_name_snapshot'     => 'علی نمونه‌ای',
            'national_id_snapshot'       => '0499370899',
            'personnel_code_snapshot'    => '10234',
            'family_count_snapshot'      => $sampleFamily,
            'amount_per_person_snapshot' => $sampleAmount,
            'total_amount_snapshot'      => $sampleAmount * $sampleFamily,
            'restaurant_name'            => 'رستوران نمونه',
            'restaurant_address'         => 'خیابان نمونه، پلاک ۱۲',
            'restaurant_phone'           => '021-00000000',
            'status'                     => 'issued',
        ];

        view('letters.referral', [
            'letter'   => $letter,
            'settings' => $settingsPreview,
            'preview'  => true,
        ]);
    }
}