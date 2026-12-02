<?php
namespace App\Controllers;

use App\Auth;
use App\Models\Consumption;
use App\Models\Employee;
use App\Models\FinanceBatch;
use App\Models\Period;
use App\Models\ReferralLetter;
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

        $stats = [
            'employees'        => Employee::activeCount(),
            'letters_in_period'=> $this->lettersInPeriod($activePeriod),
            'used_letters'     => Consumption::confirmedCount(),
            'draft_batches'    => FinanceBatch::draftCount(),
            'sent_to_finance'  => $this->sentToFinanceCount(),
            'users'            => $this->userCount(),
        ];

        $settings = Setting::get();

        $chartData = [
            'letters_by_month'  => $this->getMonthlyStats('referral_letters', 'issue_date', 'COUNT(*)'),
            'amounts_by_month'  => $this->getMonthlyStats('consumption_records', 'visit_date', 'COALESCE(SUM(amount_used), 0)', "status = 'confirmed'"),
            'batches_by_status' => $this->getBatchesByStatus(),
            'top_restaurants'   => $this->getTopRestaurants(),
        ];

        // ⚡ داده‌های تکمیلی داشبورد
        $periodInfo     = $this->periodProgress($activePeriod);
        $pendingFinance = $this->pendingFinanceSummary();
        $unusedLetters  = $this->unusedLettersCount($activePeriod);
        $recentLetters  = $this->recentLetters(6);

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
     * مصرف‌های تأییدشده که هنوز در هیچ دستهٔ مالی نیستند
     */
    private function pendingFinanceSummary(): array
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS c, COALESCE(SUM(cr.amount_used), 0) AS total
             FROM consumption_records cr
             WHERE cr.deleted_at IS NULL
               AND cr.status = 'confirmed'
               AND NOT EXISTS (
                   SELECT 1 FROM finance_batch_items fbi
                   WHERE fbi.consumption_record_id = cr.id
               )"
        );
        return [
            'count'  => (int) ($row['c'] ?? 0),
            'amount' => (float) ($row['total'] ?? 0),
        ];
    }

    /**
     * نامه‌های دورهٔ فعال بدون مصرف
     */
    private function unusedLettersCount(?array $period): int
    {
        if (!$period) return 0;
        $row = Database::selectOne(
            "SELECT COUNT(*) AS c
             FROM referral_letters rl
             WHERE rl.deleted_at IS NULL
               AND rl.status IN ('issued','printed')
               AND rl.issue_date::date BETWEEN :start AND :end
               AND NOT EXISTS (
                   SELECT 1 FROM consumption_records cr
                   WHERE cr.referral_letter_id = rl.id AND cr.deleted_at IS NULL
               )",
            ['start' => $period['start_date'], 'end' => $period['end_date']]
        );
        return (int) ($row['c'] ?? 0);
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

    private function userCount(): int
    {
        $row = Database::selectOne("SELECT COUNT(*) AS c FROM users WHERE deleted_at IS NULL AND is_active = TRUE");
        return (int) ($row['c'] ?? 0);
    }

    private function lettersInPeriod(?array $period): int
    {
        if (!$period) return 0;
        $row = Database::selectOne(
            "SELECT COUNT(*) AS c FROM referral_letters
             WHERE deleted_at IS NULL
               AND status IN ('issued','printed')
               AND issue_date::date BETWEEN :start AND :end",
            ['start' => $period['start_date'], 'end' => $period['end_date']]
        );
        return (int) ($row['c'] ?? 0);
    }

    private function sentToFinanceCount(): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS c FROM finance_batches WHERE status = 'sent'"
        );
        return (int) ($row['c'] ?? 0);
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

    private function getTopRestaurants(): array
    {
        try {
            $rows = Database::select("
                SELECT r.name,
                       COUNT(cr.id) AS c,
                       COALESCE(SUM(cr.amount_used), 0) AS total
                FROM restaurants r
                LEFT JOIN consumption_records cr
                    ON cr.restaurant_id = r.id
                    AND cr.deleted_at IS NULL
                    AND cr.status = 'confirmed'
                WHERE r.deleted_at IS NULL
                GROUP BY r.id, r.name
                ORDER BY total DESC, c DESC
                LIMIT 5
            ");
            $labels = []; $values = [];
            foreach ($rows as $r) {
                $labels[] = $r['name'];
                $values[] = (float) $r['total'];
            }
            if (empty($labels)) { $labels = ['—']; $values = [0]; }
            return ['labels' => $labels, 'values' => $values];
        } catch (\Throwable $e) {
            error_log('[Dashboard] getTopRestaurants: ' . $e->getMessage());
            return ['labels' => ['—'], 'values' => [0]];
        }
    }
}