<?php
namespace App\Controllers\Admin;

use App\Auth;
use App\Csrf;
use App\Flash;
use App\Models\ImportLog;
use App\Services\ImportService;

class ImportController
{
    public function form(): void
    {
        $logs = ImportLog::latest(10);
        view_layout('app', 'admin.import', [
            'logs'  => $logs,
            'title' => 'ایمپورت اکسل پرسنل',
        ]);
    }

    /** مرحله ۱: آپلود → ذخیره + نمایش نگاشت */
    public function map(): void
    {
        Csrf::check();

        if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            Flash::error('فایل آپلود نشد.');
            redirect('/admin/import');
        }
        $file = $_FILES['file'];
        if ($file['size'] > 15 * 1024 * 1024) {
            Flash::error('حجم فایل نباید بیش از ۱۵ مگابایت باشد.');
            redirect('/admin/import');
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv','txt','xlsx','xls'], true)) {
            Flash::error('فرمت فایل پشتیبانی نمی‌شود.');
            redirect('/admin/import');
        }

        $uploadDir = cfg('uploads_path') . '/imports';
        if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);
        $tmpPath = $uploadDir . '/' . bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $tmpPath)) {
            Flash::error('خطا در ذخیره‌ی فایل.');
            redirect('/admin/import');
        }

        try {
            $service = new ImportService();
            $result = $service->saveAndAnalyze($tmpPath, $file['name'], Auth::user()['id']);
            @unlink($tmpPath);

            if (!$result['ok']) {
                Flash::error($result['error']);
                redirect('/admin/import');
            }

            view_layout('app', 'admin.import-map', [
                'token'        => $result['token'],
                'headers'      => $result['headers'],
                'autoMap'      => $result['auto_map'],
                'sampleRows'   => $result['sample_rows'],
                'originalName' => $file['name'],
                'title'        => 'نگاشت ستون‌ها',
            ]);
        } catch (\Throwable $e) {
            @unlink($tmpPath);
            error_log('[Import map] ' . $e->getMessage());
            Flash::error('خطا: ' . $e->getMessage());
            redirect('/admin/import');
        }
    }

    /** مرحله ۲: دریافت نگاشت → نمایش پیش‌نمایش */
    public function preview(): void
    {
        Csrf::check();

        $token   = trim((string) post('token', ''));
        $mapping = $_POST['mapping'] ?? [];

        if (!is_array($mapping)) $mapping = [];

        try {
            $service = new ImportService();
            $result = $service->previewWithMapping($token, $mapping, Auth::user()['id']);

            if (!$result['ok']) {
                Flash::error($result['error']);
                redirect('/admin/import');
            }

            view_layout('app', 'admin.import-preview', [
                'token'        => $result['token'],
                'summary'      => $result['summary'],
                'rows'         => $result['rows'],
                'originalName' => 'پیش‌نمایش ایمپورت',
                'title'        => 'پیش‌نمایش ایمپورت',
            ]);
        } catch (\Throwable $e) {
            error_log('[Import preview] ' . $e->getMessage());
            Flash::error('خطا: ' . $e->getMessage());
            redirect('/admin/import');
        }
    }

    /** مرحله ۳: تأیید و اجرا */
    public function confirm(): void
    {
        Csrf::check();

        $token = trim((string) post('token', ''));

        try {
            $service = new ImportService();
            $result = $service->executePreview($token, Auth::user()['id']);

            if (!$result['ok']) {
                Flash::error($result['error']);
                redirect('/admin/import');
            }

            if (!empty($result['errors'])) {
                $_SESSION['_import_errors'] = $result['errors'];
            }

            Flash::success(
                "ایمپورت انجام شد: {$result['success']} موفق، {$result['failed']} خطا از مجموع {$result['total']} ردیف."
            );
            redirect('/admin/import');
        } catch (\Throwable $e) {
            error_log('[Import confirm] ' . $e->getMessage());
            Flash::error('خطا: ' . $e->getMessage());
            redirect('/admin/import');
        }
    }

    /** دانلود فایل نمونه */
    public function downloadSample(): void
    {
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="sample-employees.csv"');
        $out = fopen('php://output', 'w');
        fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
        fputcsv($out, ['کد پرسنلی', 'نام', 'نام خانوادگی', 'کد ملی', 'مجموع خانوار', 'تلفن همراه']);
        $rows = [
            ['10234','علی','احمدی','0499370899','3','09121234567'],
            ['10235','مریم','رضایی','0963696991','2','09122345678'],
            ['10236','حسین','محمدی','0084575948','4','09123456789'],
            ['10237','فاطمه','کریمی','0013542419','1','09124567890'],
            ['10238','محمد','حسینی','0873712868','5','09125678901'],
        ];
        foreach ($rows as $r) fputcsv($out, $r);
        fclose($out);
        exit;
    }
}