<?php
namespace App\Controllers\Admin;

use App\Auth;
use App\AuditLog;
use App\Csrf;
use App\Flash;
use App\Database;

class ToolsController
{
    /**
     * صفحه‌ی ابزارها
     */
    public function index(): void
    {
        if (!Auth::can('tools.manage')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        $stats = $this->getStats();

        view_layout('app', 'admin.tools', [
            'stats' => $stats,
            'title' => 'ابزارهای سیستم',
        ]);
    }

    /**
     * دانلود بکاپ دیتابیس
     */
    public function downloadBackup(): void
    {
        if (!Auth::can('tools.manage')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        $db = require __DIR__ . '/../../../config/database.php';

        $filename = 'backup-' . date('Ymd-His') . '.sql';

        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        // استفاده از pg_dump (روی هاست، ممکن است نصب نباشد)
        $pgDump = trim((string) @shell_exec('which pg_dump 2>/dev/null'));
        if ($pgDump === '' || !is_file($pgDump)) {
            Flash::error('pg_dump روی سرور نصب نیست. با مدیر سیستم تماس بگیرید.');
            redirect('/admin/tools');
            return;
        }

        $cmd = sprintf(
            'PGPASSWORD=%s %s -h %s -p %s -U %s -Fp %s 2>/dev/null',
            escapeshellarg($db['password']),
            escapeshellarg($pgDump),
            escapeshellarg($db['host']),
            escapeshellarg($db['port']),
            escapeshellarg($db['username']),
            escapeshellarg($db['database'])
        );

        passthru($cmd);

        AuditLog::record('admin.backup_downloaded', 'Database', null);
        exit;
    }

    /**
     * نمایش لاگ‌ها
     */
    public function viewLog(string $file): void
    {
        if (!Auth::can('tools.manage')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        $allowed = ['app', 'cleanup', 'backup'];
        if (!in_array($file, $allowed, true)) {
            http_response_code(404);
            die('یافت نشد');
        }

        $path = cfg('logs_path') . '/' . $file . '.log';
        $content = is_file($path) ? file_get_contents($path) : 'لاگ خالی است.';

        // نمایش ۵۰۰ خط آخر
        $lines = array_slice(array_reverse(explode("\n", $content)), 0, 500);

        view_layout('app', 'admin.log-viewer', [
            'lines' => $lines,
            'file'  => $file,
            'title' => 'مشاهده لاگ ' . $file,
        ]);
    }

    /**
     * پاکسازی دستی
     */
    public function cleanup(): void
    {
        if (!Auth::can('tools.manage')) {
            http_response_code(403);
            view('errors.403');
            return;
        }

        Csrf::check();

        // اجرای اسکریپت cleanup اگر موجود باشد
        $script = __DIR__ . '/../../../scripts/cleanup.php';
        if (!is_file($script)) {
            Flash::error('اسکریپت پاکسازی یافت نشد.');
            redirect('/admin/tools');
            return;
        }

        ob_start();
        require $script;
        $output = ob_get_clean();

        AuditLog::record('admin.cleanup', null, null, null, null, 'success',
            'پاکسازی دستی توسط ادمین');

        Flash::success('پاکسازی انجام شد. ' . strip_tags((string) $output));
        redirect('/admin/tools');
    }

    /**
     * آمار سیستم
     */
    private function getStats(): array
    {
        $stats = [
            'db_size'    => '—',
            'counts'     => [],
            'php_version'=> PHP_VERSION,
            'server'     => $_SERVER['SERVER_SOFTWARE'] ?? 'نامشخص',
            'disk_free'  => @disk_free_space(__DIR__),
            'disk_total' => @disk_total_space(__DIR__),
        ];

        try {
            $pdo = Database::pdo();

            // حجم دیتابیس
            try {
                $size = $pdo->query(
                    "SELECT pg_size_pretty(pg_database_size(current_database())) AS s"
                )->fetchColumn();
                $stats['db_size'] = $size ?: '—';
            } catch (\Throwable $e) {
                $stats['db_size'] = '—';
            }

            // تعداد رکوردها
            $tables = [
                'users', 'employees', 'restaurants',
                'referral_letters', 'consumption_records',
                'finance_batches', 'audit_logs',
            ];

            foreach ($tables as $table) {
                try {
                    $count = (int) $pdo->query("SELECT COUNT(*) FROM {$table}")->fetchColumn();
                    $stats['counts'][$table] = $count;
                } catch (\Throwable $e) {
                    $stats['counts'][$table] = 0;
                }
            }
        } catch (\Throwable $e) {
            error_log('[Tools] stats failed: ' . $e->getMessage());
        }

        return $stats;
    }
}