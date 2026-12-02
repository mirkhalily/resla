<?php
namespace App\Controllers\Report;

use App\Database;
use App\JalaliDate;
use App\Models\Consumption;
use App\Models\FinanceBatch;
use App\Models\ReferralLetter;

class ReportController
{
    public function letters(): void
    {
        $search = trim((string) get('q', ''));
        $status = (string) get('status', '');
        $from   = (string) get('from', '');
        $to     = (string) get('to', '');
        $page   = max(1, (int) get('page', 1));

        $fromDate = JalaliDate::parse($from);
        $toDate   = JalaliDate::parse($to);

        $result = ReferralLetter::listWithFilters($search, $status, $fromDate, $toDate, $page);

        view_layout('app', 'reports.letters', [
            'result'  => $result,
            'filters' => compact('search', 'status', 'from', 'to'),
            'title'   => 'گزارش نامه‌ها',
        ]);
    }

    public function consumptions(): void
    {
        $status = (string) get('status', '');
        $restaurantId = get('restaurant_id');
        $from   = (string) get('from', '');
        $to     = (string) get('to', '');
        $page   = max(1, (int) get('page', 1));

        $fromDate = JalaliDate::parse($from);
        $toDate   = JalaliDate::parse($to);

        $result = Consumption::listWithFilters(
            $status,
            $restaurantId ? (int) $restaurantId : null,
            $fromDate,
            $toDate,
            $page
        );

        $restaurants = Database::select("SELECT id, name FROM restaurants WHERE deleted_at IS NULL ORDER BY name");

        view_layout('app', 'reports.consumptions', [
            'result'      => $result,
            'restaurants' => $restaurants,
            'filters'     => compact('status', 'restaurantId', 'from', 'to'),
            'title'       => 'گزارش استفاده‌ها',
        ]);
    }

    public function pendingFinance(): void
        {
        $records = Consumption::pendingForFinance();
        $total = array_sum(array_map(fn($r) => (int) $r['amount_used'], $records));

        $drafts = Database::select(
            "SELECT fb.*, u.full_name AS exporter_name
             FROM finance_batches fb
             LEFT JOIN users u ON u.id = fb.exported_by
             WHERE fb.status = 'draft'
             ORDER BY fb.exported_at DESC"
        );

        view_layout('app', 'reports.pending-finance', [
            'records' => $records,
            'total'   => $total,
            'drafts'  => $drafts,
            'title'   => 'در انتظار ارسال به مالی',
        ]);
    }

    public function batches(): void
    {
        $status = (string) get('status', '');
        $page   = max(1, (int) get('page', 1));

        $result = FinanceBatch::listWithFilters($status, null, null, $page);

        view_layout('app', 'reports.batches', [
            'result'  => $result,
            'filters' => ['status' => $status],
            'title'   => 'گزارش دسته‌های مالی',
        ]);
    }
	public function exportLettersCsv(): void
{
    $search = trim((string) get('q', ''));
    $status = (string) get('status', '');
    $from   = \App\JalaliDate::parse((string) get('from', ''));
    $to     = \App\JalaliDate::parse((string) get('to', ''));

    $result = ReferralLetter::listWithFilters($search, $status, $from, $to, 1);

    // برای export، همه‌ی ردیف‌ها را می‌خواهیم (نه فقط ۲۰)
    $sql = "SELECT rl.*, r.name AS restaurant_name
            FROM referral_letters rl
            LEFT JOIN restaurants r ON r.id = rl.restaurant_id
            WHERE rl.deleted_at IS NULL";
    $params = [];
    if ($search !== '') {
        $sql .= " AND (rl.letter_number ILIKE :s OR rl.employee_name_snapshot ILIKE :s)";
        $params['s'] = '%' . $search . '%';
    }
    if ($status !== '') {
        $sql .= " AND rl.status = :st";
        $params['st'] = $status;
    }
    if ($from) { $sql .= " AND rl.issue_date >= :from"; $params['from'] = $from; }
    if ($to)   { $sql .= " AND rl.issue_date <= :to::date + INTERVAL '1 day'"; $params['to'] = $to; }
    $sql .= " ORDER BY rl.issue_date DESC LIMIT 10000";

    $rows = \App\Database::select($sql, $params);

    $this->streamCsv('letters-' . date('Ymd') . '.csv', [
        'شماره نامه', 'نام کارمند', 'کد ملی', 'رستوران', 'تاریخ صدور',
        'تعداد خانواده', 'نرخ هر نفر', 'مبلغ کل', 'وضعیت',
    ], $rows, function ($r) {
        return [
            $r['letter_number'],
            $r['employee_name_snapshot'],
            $r['national_id_snapshot'],
            $r['restaurant_name'] ?? '—',
            \App\JalaliDate::format($r['issue_date']),
            $r['family_count_snapshot'],
            $r['amount_per_person_snapshot'],
            $r['total_amount_snapshot'],
            ['issued'=>'صادر شده','printed'=>'چاپ شده','canceled'=>'ابطال شده'][$r['status']] ?? $r['status'],
        ];
    });
}

public function exportConsumptionsCsv(): void
{
    $status = (string) get('status', '');
    $restaurantId = get('restaurant_id');
    $from = \App\JalaliDate::parse((string) get('from', ''));
    $to   = \App\JalaliDate::parse((string) get('to', ''));

    $sql = "SELECT cr.*, e.first_name, e.last_name, e.national_id, r.name AS restaurant_name
            FROM consumption_records cr
            LEFT JOIN employees e   ON e.id = cr.employee_id
            LEFT JOIN restaurants r ON r.id = cr.restaurant_id
            WHERE cr.deleted_at IS NULL";
    $params = [];
    if ($status !== '') { $sql .= " AND cr.status = :st"; $params['st'] = $status; }
    if ($restaurantId) { $sql .= " AND cr.restaurant_id = :rid"; $params['rid'] = (int) $restaurantId; }
    if ($from) { $sql .= " AND cr.visit_date >= :from"; $params['from'] = $from; }
    if ($to)   { $sql .= " AND cr.visit_date <= :to"; $params['to'] = $to; }
    $sql .= " ORDER BY cr.visit_date DESC LIMIT 10000";

    $rows = \App\Database::select($sql, $params);

    $this->streamCsv('consumptions-' . date('Ymd') . '.csv', [
        'تاریخ مراجعه', 'نام کارمند', 'کد ملی', 'رستوران', 'مبلغ', 'وضعیت',
    ], $rows, function ($r) {
        return [
            \App\JalaliDate::format($r['visit_date']),
            trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? '')),
            $r['national_id'] ?? '—',
            $r['restaurant_name'] ?? '—',
            $r['amount_used'],
            ['pending'=>'در انتظار','confirmed'=>'تأیید','rejected'=>'رد'][$r['status']] ?? $r['status'],
        ];
    });
}

/**
 * استریم CSV با BOM برای Excel فارسی
 */
private function streamCsv(string $filename, array $headers, array $rows, callable $mapper): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $out = fopen('php://output', 'w');

    // BOM برای اکسل
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

    fputcsv($out, $headers);
    foreach ($rows as $r) {
        fputcsv($out, $mapper($r));
    }

    fclose($out);
    exit;
}
public function missingLetters(): void
{
    $days = max(1, (int) get('days', 180));

    $sql = "SELECT e.id, e.first_name, e.last_name, e.national_id,
                   e.department, e.family_count,
                   (SELECT MAX(rl.issue_date)
                    FROM referral_letters rl
                    WHERE rl.employee_id = e.id
                      AND rl.deleted_at IS NULL) AS last_letter_date
            FROM employees e
            WHERE e.deleted_at IS NULL
              AND e.is_active = TRUE
              AND NOT EXISTS (
                  SELECT 1 FROM referral_letters rl
                  WHERE rl.employee_id = e.id
                    AND rl.deleted_at IS NULL
                    AND rl.status IN ('issued','printed')
                    AND rl.issue_date >= NOW() - INTERVAL '1 day' * :days
              )
            ORDER BY last_letter_date NULLS FIRST, e.last_name";

    $employees = \App\Database::select($sql, ['days' => $days]);

    view_layout('app', 'reports.missing-letters', [
        'employees' => $employees,
        'days'      => $days,
        'title'     => 'کارمندان بدون نامه',
    ]);
}
}