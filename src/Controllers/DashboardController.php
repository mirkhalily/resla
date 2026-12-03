<?php
namespace App\Controllers;

use App\Auth;
use App\Models\Period;
use App\Models\Setting;
use App\Database;

class DashboardController
{
    public function redirect(): void
    {
        redirect('/dashboard');
    }

    public function index(): void
    {
        $user = Auth::user();
        if (!$user) redirect('/login');

        $activePeriod = Period::active();
        $settings     = Setting::get();

        // ⚡ همهٔ آمارها در ۲ کوئری (قبلاً ۸ کوئری جدا)
        [$stats, $pendingFinance, $unusedLetters] = $this->statsSummary($activePeriod);

        // ⚡ نمودارها با کش ۱۰ دقیقه‌ای
        $chartData = $this->chartDataCached();

        $periodInfo    = $this->periodProgress($activePeriod);
        $recentLetters = $this->recentLetters(6);

        view_layout('app', 'admin.dashboard', [
            'stats'          => $stats,
            'settings'       => $settings,
            'activePeriod'   => $activePeriod,
            'periodInfo'     => $periodInfo,
            'pendingFinance' => $pendingFinance,
            'unusedLetters'  => $unusedLetters,
            'recentLetters'  => $recentLetters,
            'chartData'      => $chartData,
            'title'          => 'داشبورد',
        ]);
    }

    /**
     * ⚡ خلاصهٔ همهٔ آمارهای داشبورد در ۲ کوئری
     * @return array{0: array, 1: array, 2: int} [stats, pendingFinance, unusedLetters]
     */
    private function statsSummary(?array $period): array
    {
        // کوئری ۱: آمارهای مستقل از دوره
        $row = Database::selectOne(
            "SELECT
                (SELECT COUNT(*) FROM employees WHERE is_active = TRUE AND deleted_at IS NULL) AS employees,
                (SELECT COUNT(*) FROM consumption_records WHERE status = 'confirmed' AND deleted_at IS NULL) AS used_letters,
                (SELECT COUNT(*) FROM finance_batches WHERE status = 'draft') AS draft_batches,
                (SELECT COUNT(*) FROM finance_batches WHERE status = 'sent') AS sent_to_finance,
                (SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND is_active = TRUE) AS users,
                (SELECT COUNT(*) FROM consumption_records cr
                  WHERE cr.deleted_at IS NULL AND cr.status = 'confirmed'
                    AND NOT EXISTS (SELECT 1 FROM finance_batch_items fbi WHERE fbi.consumption_record_id = cr.id)) AS pending_count,
                (SELECT COALESCE(SUM(cr.amount_used), 0) FROM consumption_records cr
                  WHERE cr.deleted_at IS NULL AND cr.status = 'confirmed'
                    AND NOT EXISTS (SELECT 1 FROM finance_batch_items fbi WHERE fbi.consumption_record_id = cr.id)) AS pending_amount"
        ) ?? [];

        // کوئری ۲: آمارهای وابسته به دورهٔ فعال
        $lettersInPeriod = 0;
        $unusedLetters   = 0;

        if ($period) {
            $prow = Database::selectOne(
                "SELECT
                    (SELECT COUNT(*) FROM referral_letters
                      WHERE deleted_at IS NULL AND status IN ('issued','printed')
                        AND issue_date::date BETWEEN :start AND :end) AS letters_in_period,
                    (SELECT COUNT(*) FROM referral_letters rl
                      WHERE rl.deleted_at IS NULL AND rl.status IN ('issued','printed')
                        AND rl.issue_date::date BETWEEN :start AND :end
                        AND NOT EXISTS (
                            SELECT 1 FROM consumption_records cr
                            WHERE cr.referral_letter_id = rl.id AND cr.deleted_at IS NULL)) AS unused_letters",
                ['start' => $period['start_date'], 'end' => $period['end_date']]
            ) ?? [];
            $lettersInPeriod = (int) ($prow['letters_in_period'] ?? 0);
            $unusedLetters   = (int) ($prow['unused_letters'] ?? 0);
        }

        $stats = [
            'employees'         => (int) ($row['employees'] ?? 0),
            'letters_in_period' => $lettersInPeriod,
            'used_letters'      => (int) ($row['used_letters'] ?? 0),
            'draft_batches'     => (int) ($row['draft_batches'] ?? 0),
            'sent_to_finance'   => (int) ($row['sent_to_finance'] ?? 0),
            'users'             => (int) ($row['users'] ?? 0),
        ];

        $pendingFinance = [
            'count'  => (int) ($row['pending_count'] ?? 0),
            'amount' => (float) ($row['pending_amount'] ?? 0),
        ];

        return [$stats, $pendingFinance, $unusedLetters];
    }

    /**
     * ⚡ دادهٔ نمودارها با کش فایلی ۱۰ دقیقه‌ای (storage/cache)
     */
    private function chartDataCached(): array
    {
        $cacheDir  = __DIR__ . '/../../storage/cache';
        $cacheFile = $cacheDir . '/dashboard-charts.json';

        if (is_file($cacheFile) && (time() - (int) filemtime($cacheFile)) < 600) {
            $cached = json_decode((string) file_get_contents($cacheFile), true);
            if (is_array($cached) && isset($cached['letters_by_month'])) {
                return $cached;
            }
        }

        $data = [
            'letters_by_month'  => $this->getMonthlyStats('referral_letters', 'issue_date', 'COUNT(*)'),
            'amounts_by_month'  => $this->getMonthlyStats('consumption_records', 'visit_date', 'COALESCE(SUM(amount_used), 0)', "status = 'confirmed'"),
            'batches_by_status' => $this->getBatchesByStatus(),
            'restaurants'       => $this->restaurantsIssuedVsUsed(),
        ];

        if (!is_dir($cacheDir)) @mkdir($cacheDir, 0775, true);
        @file_put_contents($cacheFile, json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);

        return $data;
    }

    /**
     * پیشرفت دورهٔ فعال
     */
    private function periodProgress(?array $period): ?array
    {
        if (!$period) return null;

        $start = strtotime((string) $period['start_date']);
        $end   = strtotime((string) $period['end_date']);
        $now   = time();
        $total = max(1, $end - $start);
        $elapsed = min(max(0, $now - $start), $total);

        return [
            'days_total' => (int) round($total / 86400),
            'days_left'  => max(0, (int) ceil(($end - $now) / 86400)),
            'percent'    => (int) round($elapsed / $total * 100),
        ];
    }

    /**
     * آخرین معرفی‌نامه‌ها
     */
    private function recentLetters(int $limit): array
    {
        $limit = max(1, min(20, $limit));
        return Database::select(
            "SELECT rl.id, rl.letter_number, rl.status, rl.issue_date,
                    rl.total_amount_snapshot, rl.employee_name_snapshot,
                    r.name AS restaurant_name
             FROM referral_letters rl
             LEFT JOIN restaurants r ON r.id = rl.restaurant_id
             WHERE rl.deleted_at IS NULL
             ORDER BY rl.issue_date DESC
             LIMIT {$limit}"
        );
    }

    private function getMonthlyStats(string $table, string $dateCol, string $agg, string $extraWhere = ''): array
    {
        try {
            $where = "deleted_at IS NULL AND {$dateCol} >= NOW() - INTERVAL '6 months'";
            if ($extraWhere !== '') $where .= " AND {$extraWhere}";

            $rows = Database::select("
                SELECT EXTRACT(YEAR FROM {$dateCol})::int AS y,
                       EXTRACT(MONTH FROM {$dateCol})::int AS m,
                       {$agg} AS v
                FROM {$table}
                WHERE {$where}
                GROUP BY y, m
                ORDER BY y, m
            ");

            $jalaliMonths = ['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور',
                             'مهر','آبان','آذر','دی','بهمن','اسفند'];

            $labels = [];
            $values = [];

            foreach ($rows as $r) {
                try {
                    [$jy, $jm] = \App\JalaliDate::toJalali((int)$r['y'], (int)$r['m'], 15);
                    $labels[] = $jalaliMonths[$jm - 1] ?? '—';
                } catch (\Throwable $e) {
                    $labels[] = '—';
                }
                $values[] = is_numeric($r['v']) ? (float) $r['v'] : 0;
            }

            if (empty($labels)) {
                $labels = ['—'];
                $values = [0];
            }

            return ['labels' => $labels, 'values' => $values];
        } catch (\Throwable $e) {
            error_log('[Dashboard] getMonthlyStats: ' . $e->getMessage());
            return ['labels' => ['—'], 'values' => [0]];
        }
    }

    private function getBatchesByStatus(): array
    {
        try {
            $rows = Database::select(
                "SELECT status, COUNT(*) AS c FROM finance_batches GROUP BY status"
            );
            $map = ['draft'=>'پیش‌نویس','sent'=>'ارسال شده','canceled'=>'ابطال'];
            $labels = []; $values = [];
            foreach ($rows as $r) {
                $labels[] = $map[$r['status']] ?? $r['status'];
                $values[] = (int) $r['c'];
            }
            if (empty($labels)) { $labels = ['—']; $values = [0]; }
            return ['labels' => $labels, 'values' => $values];
        } catch (\Throwable $e) {
            error_log('[Dashboard] getBatchesByStatus: ' . $e->getMessage());
            return ['labels' => ['—'], 'values' => [0]];
        }
    }

    /**
     * ⚡ نمودار رستوران‌ها: مبلغ صادرشده در برابر مبلغ استفاده‌شده (۶ رستوران برتر)
     */
    private function restaurantsIssuedVsUsed(): array
    {
        try {
            $rows = Database::select(
                "SELECT r.name,
                        COALESCE(SUM(rl.total_amount_snapshot) FILTER (WHERE rl.status IN ('issued','printed')), 0) AS issued,
                        COALESCE(SUM(cr.amount_used) FILTER (WHERE cr.status = 'confirmed' AND cr.deleted_at IS NULL), 0) AS used
                 FROM restaurants r
                 LEFT JOIN referral_letters rl
                        ON rl.restaurant_id = r.id AND rl.deleted_at IS NULL
                 LEFT JOIN consumption_records cr
                        ON cr.referral_letter_id = rl.id
                 WHERE r.deleted_at IS NULL AND r.is_active = TRUE
                 GROUP BY r.id, r.name
                 ORDER BY issued DESC
                 LIMIT 6"
            );

            $labels = [];
            $issued = [];
            $used   = [];
            foreach ($rows as $r) {
                $labels[] = (string) $r['name'];
                $issued[] = is_numeric($r['issued']) ? (float) $r['issued'] : 0;
                $used[]   = is_numeric($r['used']) ? (float) $r['used'] : 0;
            }
            if (empty($labels)) {
                $labels = ['—'];
                $issued = [0];
                $used   = [0];
            }
            return ['labels' => $labels, 'issued' => $issued, 'used' => $used];
        } catch (\Throwable $e) {
            error_log('[Dashboard] restaurantsIssuedVsUsed: ' . $e->getMessage());
            return ['labels' => ['—'], 'issued' => [0], 'used' => [0]];
        }
    }
}