<?php
namespace App\Models;

use App\Database;

class Period extends BaseModel
{
    protected static string $table = 'periods';
    protected static array  $allowedOrder = [
        'id', 'title', 'start_date', 'end_date', 'amount_per_person',
        'is_enabled', 'created_at', 'updated_at',
    ];

    // ═══════════════════════════════════════════════════════════
    // دوره‌ی فعال
    // ═══════════════════════════════════════════════════════════

    /**
     * دوره‌ی فعال فعلی (تاریخ امروز بین start_date و end_date باشد)
     */
    public static function active(): ?array
    {
        return Database::selectOne(
            "SELECT * FROM periods
             WHERE is_enabled = TRUE
               AND start_date <= CURRENT_DATE
               AND end_date   >= CURRENT_DATE
             ORDER BY start_date DESC
             LIMIT 1"
        );
    }

    /**
     * آیا یک دوره‌ی فعال وجود دارد؟
     */
    public static function hasActive(): bool
    {
        return self::active() !== null;
    }

    // ═══════════════════════════════════════════════════════════
    // لیست دوره‌ها
    // ═══════════════════════════════════════════════════════════

    /**
     * همه‌ی دوره‌ها با وضعیت محاسبه‌شده + صفحه‌بندی
     */
    public static function allWithStatus(int $page = 1, int $perPage = 20): array
    {
        $page    = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset  = ($page - 1) * $perPage;

        $totalRow = Database::selectOne("SELECT COUNT(*) AS c FROM periods");
        $total    = (int) ($totalRow['c'] ?? 0);

        $rows = Database::select(
            "SELECT * FROM periods
             ORDER BY start_date DESC
             LIMIT {$perPage} OFFSET {$offset}"
        );

        foreach ($rows as &$r) {
            $r['computed_status'] = self::computedStatus($r);
        }
        unset($r);

        return [
            'data'      => $rows,
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $perPage,
            'last_page' => max(1, (int) ceil($total / $perPage)),
            'from'      => $total ? $offset + 1 : 0,
            'to'        => min($total, $offset + $perPage),
        ];
    }

    /**
     * همه‌ی دوره‌های فعال (فقط برای انتخاب در UI)
     */
    public static function activeList(): array
    {
        return Database::select(
            "SELECT * FROM periods
             WHERE is_enabled = TRUE
             ORDER BY start_date DESC"
        );
    }

    // ═══════════════════════════════════════════════════════════
    // وضعیت محاسبه‌شده
    // ═══════════════════════════════════════════════════════════

    /**
     * وضعیت محاسبه‌شده: active | upcoming | expired | disabled
     */
    public static function computedStatus(array $p): string
    {
        if (empty($p['is_enabled']) || $p['is_enabled'] === 'f' || $p['is_enabled'] === 'false') {
            return 'disabled';
        }

        $today = date('Y-m-d');

        if ($p['end_date'] < $today)   return 'expired';
        if ($p['start_date'] > $today) return 'upcoming';

        return 'active';
    }

    /**
     * برچسب فارسی وضعیت
     */
    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'active'   => 'فعال',
            'upcoming' => 'در انتظار شروع',
            'expired'  => 'منقضی',
            'disabled' => 'غیرفعال',
            default    => '—',
        };
    }

    /**
     * رنگ Bootstrap برای Badge
     */
    public static function statusColor(string $status): string
    {
        return match ($status) {
            'active'   => 'success',
            'upcoming' => 'info',
            'expired'  => 'secondary',
            'disabled' => 'danger',
            default    => 'secondary',
        };
    }

    // ═══════════════════════════════════════════════════════════
    // نقشه‌ی نامه‌های صادرشده
    // ═══════════════════════════════════════════════════════════

    /**
     * آیا کارکنان انتخاب‌شده در این دوره نامه گرفته‌اند؟
     *
     * ⚡ چک اصلی: بر اساس period_id (نامه‌های جدید)
     * ⚡ چک fallback: بر اساس بازه‌ی تاریخی (نامه‌های قدیمی بدون period_id)
     *
     * @param  array<int> $employeeIds
     * @param  array      $period      رکورد دوره
     * @return array<int, array>       map employee_id → letter
     */
    public static function lettersIssuedMap(array $employeeIds, array $period): array
    {
        if (empty($employeeIds)) return [];

        $placeholders = [];
        $params = [
            'active_pid' => (int) $period['id'],
            'start'      => $period['start_date'],
            'end'        => $period['end_date'],
        ];

        foreach ($employeeIds as $k => $id) {
            $key = 'eid' . $k;
            $placeholders[] = ':' . $key;
            $params[$key] = (int) $id;
        }
        $inSql = implode(',', $placeholders);

        $rows = Database::select(
            "SELECT DISTINCT ON (rl.employee_id)
                    rl.employee_id,
                    rl.id,
                    rl.letter_number,
                    rl.issue_date,
                    rl.status,
                    rl.period_id,
                    p.title AS period_title
             FROM referral_letters rl
             LEFT JOIN periods p ON p.id = rl.period_id
             WHERE rl.employee_id IN ({$inSql})
               AND rl.status IN ('issued','printed')
               AND rl.deleted_at IS NULL
               AND (
                   -- ⚡ نامه‌ای که صریحاً در همین دوره صادر شده
                   rl.period_id = :active_pid
                   OR (
                       -- ⚡ نامه‌های قدیمی (قبل از افزودن period_id)
                       -- که تاریخشان در بازه‌ی این دوره است
                       rl.period_id IS NULL
                       AND rl.issue_date::date BETWEEN :start AND :end
                   )
               )
             ORDER BY rl.employee_id, rl.issue_date DESC",
            $params
        );

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['employee_id']] = $row;
        }
        return $map;
    }

    /**
     * آیا کارمند در دوره‌ی داده‌شده نامه گرفته؟
     * (استفاده برای چک تک)
     */
    public static function hasLetterForEmployee(int $employeeId, array $period): bool
    {
        $row = Database::selectOne(
            "SELECT 1 AS x
             FROM referral_letters rl
             WHERE rl.employee_id = :eid
               AND rl.status IN ('issued','printed')
               AND rl.deleted_at IS NULL
               AND (
                   rl.period_id = :pid
                   OR (
                       rl.period_id IS NULL
                       AND rl.issue_date::date BETWEEN :start AND :end
                   )
               )
             LIMIT 1",
            [
                'eid'   => $employeeId,
                'pid'   => (int) $period['id'],
                'start' => $period['start_date'],
                'end'   => $period['end_date'],
            ]
        );

        return $row !== null;
    }

    // ═══════════════════════════════════════════════════════════
    // چک تداخل
    // ═══════════════════════════════════════════════════════════

    /**
     * پیدا کردن دوره‌ی فعالی که با بازه‌ی داده‌شده تداخل دارد.
     *
     * منطق تداخل: دو بازه تداخل دارند اگر:
     *   - start_date دوره‌ی موجود <= end_date بازه‌ی جدید
     *   - end_date دوره‌ی موجود   >= start_date بازه‌ی جدید
     *
     * @param  string   $start     تاریخ شروع (Y-m-d)
     * @param  string   $end       تاریخ پایان (Y-m-d)
     * @param  int|null $excludeId برای ویرایش — خود دوره نادیده گرفته شود
     * @return array|null          دوره‌ی متداخل یا null
     */
    public static function findOverlap(
        string $start,
        string $end,
        ?int $excludeId = null
    ): ?array {
        $sql = "SELECT * FROM periods
                WHERE is_enabled = TRUE
                  AND start_date <= :end_date
                  AND end_date   >= :start_date";

        $params = [
            'start_date' => $start,
            'end_date'   => $end,
        ];

        if ($excludeId !== null) {
            $sql .= " AND id != :exclude_id";
            $params['exclude_id'] = $excludeId;
        }

        $sql .= " ORDER BY start_date DESC LIMIT 1";

        return Database::selectOne($sql, $params);
    }

    // ═══════════════════════════════════════════════════════════
    // آمار و کمکی
    // ═══════════════════════════════════════════════════════════

    /**
     * تعداد نامه‌های صادرشده در یک دوره
     */
    public static function lettersCount(int $periodId): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS c
             FROM referral_letters
             WHERE period_id = :pid
               AND status IN ('issued','printed')
               AND deleted_at IS NULL",
            ['pid' => $periodId]
        );
        return (int) ($row['c'] ?? 0);
    }

    /**
     * تعداد نامه‌های استفاده‌شده در یک دوره
     */
    public static function usedCount(int $periodId): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS c
             FROM referral_letters rl
             INNER JOIN consumption_records cr
                 ON cr.referral_letter_id = rl.id
                 AND cr.deleted_at IS NULL
                 AND cr.status = 'confirmed'
             WHERE rl.period_id = :pid
               AND rl.deleted_at IS NULL",
            ['pid' => $periodId]
        );
        return (int) ($row['c'] ?? 0);
    }

    /**
     * جمع مبلغ نامه‌های صادرشده در یک دوره
     */
    public static function totalAmount(int $periodId): int
    {
        $row = Database::selectOne(
            "SELECT COALESCE(SUM(total_amount_snapshot), 0) AS t
             FROM referral_letters
             WHERE period_id = :pid
               AND status IN ('issued','printed')
               AND deleted_at IS NULL",
            ['pid' => $periodId]
        );
        return (int) ($row['t'] ?? 0);
    }

    /**
     * آیا این دوره قابل حذف است؟
     * (نباید هیچ نامه‌ای به آن ارجاع داشته باشد)
     */
    public static function canDelete(int $periodId): bool
    {
        $row = Database::selectOne(
            "SELECT 1 AS x
             FROM referral_letters
             WHERE period_id = :pid
               AND deleted_at IS NULL
             LIMIT 1",
            ['pid' => $periodId]
        );
        return $row === null;
    }

    /**
     * نامه‌های یک دوره (برای گزارش)
     */
    public static function letters(int $periodId, int $page = 1): array
    {
        $page    = max(1, $page);
        $perPage = 20;
        $offset  = ($page - 1) * $perPage;

        $totalRow = Database::selectOne(
            "SELECT COUNT(*) AS c
             FROM referral_letters
             WHERE period_id = :pid AND deleted_at IS NULL",
            ['pid' => $periodId]
        );
        $total = (int) ($totalRow['c'] ?? 0);

        $rows = Database::select(
            "SELECT rl.*, r.name AS restaurant_name,
                    EXISTS (
                        SELECT 1 FROM consumption_records cr
                        WHERE cr.referral_letter_id = rl.id
                          AND cr.deleted_at IS NULL
                    ) AS has_consumption
             FROM referral_letters rl
             LEFT JOIN restaurants r ON r.id = rl.restaurant_id
             WHERE rl.period_id = :pid
               AND rl.deleted_at IS NULL
             ORDER BY rl.issue_date DESC
             LIMIT {$perPage} OFFSET {$offset}",
            ['pid' => $periodId]
        );

        return [
            'data'      => $rows,
            'total'     => $total,
            'page'      => $page,
            'per_page'  => $perPage,
            'last_page' => max(1, (int) ceil($total / $perPage)),
            'from'      => $total ? $offset + 1 : 0,
            'to'        => min($total, $offset + $perPage),
        ];
    }

    /**
     * دوره‌ی یک تاریخ مشخص
     */
    public static function forDate(string $date): ?array
    {
        return Database::selectOne(
            "SELECT * FROM periods
             WHERE is_enabled = TRUE
               AND start_date <= :d
               AND end_date   >= :d
             ORDER BY start_date DESC
             LIMIT 1",
            ['d' => $date]
        );
    }
}