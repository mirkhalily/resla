<?php
namespace App\Controllers\Admin;

use App\Auth;
use App\AuditLog;
use App\Csrf;
use App\Flash;
use App\Models\Setting;
use App\Validator;

class SettingController
{
    public function edit(): void
    {
        view_layout('app', 'admin.settings', [
            'settings' => Setting::get(),
            'title'    => 'تنظیمات سامانه',
        ]);
    }

    public function update(): void
    {
        Csrf::check();

        $v = Validator::make($_POST);
        $v->required('period_days', 'بازه مجاز')
          ->integer('period_days', 'بازه مجاز')
          ->between('period_days', 1, 3650, 'بازه مجاز')
          ->required('default_amount_per_person', 'نرخ هر نفر')
          ->integer('default_amount_per_person', 'نرخ هر نفر')
          ->required('university_name', 'نام دانشگاه')
          ->max('university_name', 255, 'نام دانشگاه')
          ->max('letter_serial_prefix', 20, 'پیشوند شماره');

        if ($v->fails()) {
            foreach ($v->errors() as $err) Flash::error($err);
            redirect('/admin/settings');
        }

        $data = $v->validated();
        $old  = Setting::get();

        // ═══════════════════════════════════════════════════
        // آپلود لوگو
        // ═══════════════════════════════════════════════════
        $logoPath = $old['letter_logo_path'] ?? null;

        if (!empty($_FILES['logo']['name']) && ($_FILES['logo']['error'] ?? 1) === UPLOAD_ERR_OK) {
            $file = $_FILES['logo'];
            $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            $allowedExt  = ['png', 'jpg', 'jpeg', 'svg', 'webp'];
            $allowedMime = ['image/png', 'image/jpeg', 'image/svg+xml', 'image/webp'];

            $mime = null;
            if (function_exists('mime_content_type')) {
                $mime = @mime_content_type($file['tmp_name']);
            } elseif (function_exists('finfo_open')) {
                $fi = finfo_open(FILEINFO_MIME_TYPE);
                if ($fi) {
                    $mime = finfo_file($fi, $file['tmp_name']);
                    finfo_close($fi);
                }
            }

            if (!in_array($ext, $allowedExt, true)) {
                Flash::warning('فرمت لوگو باید PNG، JPG، WEBP یا SVG باشد.');
            } elseif ($mime && !in_array($mime, $allowedMime, true)) {
                Flash::warning('فایل آپلودشده تصویر معتبر نیست.');
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                Flash::warning('حجم لوگو نباید بیش از ۲ مگابایت باشد.');
            } else {
                $logoDir = __DIR__ . '/../../../uploads/logo';
                if (!is_dir($logoDir)) {
                    @mkdir($logoDir, 0775, true);
                }

                if (!is_writable($logoDir)) {
                    Flash::error('پوشه‌ی uploads/logo قابل نوشتن نیست.');
                } else {
                    $filename = 'logo-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
                    $target   = $logoDir . '/' . $filename;

                    if (move_uploaded_file($file['tmp_name'], $target)) {
                        @chmod($target, 0644);

                        if (!empty($old['letter_logo_path'])) {
                            $oldFile = __DIR__ . '/../../../' . $old['letter_logo_path'];
                            if (is_file($oldFile)) {
                                @unlink($oldFile);
                            }
                        }

                        $logoPath = 'uploads/logo/' . $filename;
                        Flash::success('لوگو با موفقیت آپلود شد.');
                    } else {
                        Flash::error('خطا در ذخیره‌ی فایل.');
                    }
                }
            }
        }

        // ═══════════════════════════════════════════════════
        // ذخیره‌ی تنظیمات
        // ═══════════════════════════════════════════════════
        $updateData = [
            'period_days'               => (int) $data['period_days'],
            'default_amount_per_person' => (int) $data['default_amount_per_person'],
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
     * پیش‌نمایش نامه با داده‌ی نمونه
     * GET /admin/settings/letter-preview
     */
    public function letterPreview(): void
    {
        $settings = Setting::get();

        $sampleAmount = (int) ($settings['default_amount_per_person'] ?: 100000);
        $sampleFamily = 3;

        // ساخت نامه‌ی نمونه (بدون نوشتن در DB)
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
            'restaurant_name'            => 'رستوران نمونه (پیش‌نمایش)',
            'restaurant_address'         => 'خیابان نمونه، پلاک ۱۲',
            'restaurant_phone'           => '021-00000000',
            'status'                     => 'issued',
        ];

        // رندر قالب چاپ بدون Layout (همان‌طور که در LetterController::print استفاده می‌شود)
        view('letters.referral', ['letter' => $letter]);
    }
}