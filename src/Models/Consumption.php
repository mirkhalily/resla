<?php
namespace App\Models;

use App\Database;

class Consumption extends BaseModel
{
    protected static string $table = 'consumption_records';
    protected static bool   $softDeletes = true;

    protected static array $allowedOrder = [
        'id', 'visit_date', 'amount_used', 'status', 'created_at', 'updated_at',
    ];

    // ═══════════════════════════════════════════════════════
    // یافتن
    // ═══════════════════════════════════════════════════════

    public static function forLetter(int $letterId): ?array
    {
        return Database::selectOne(
            "SELECT * FROM consumption_records
             WHERE referral_letter_id = :id AND deleted_at IS NULL
             LIMIT 1",
            ['id' => $letterId]
        );
    }

    public static function isInBatch(int $id): bool
    {
        $row = Database::selectOne(
            "SELECT 1 AS x FROM finance_batch_items WHERE consumption_record_id = :id LIMIT 1",
            ['id' => $id]
        );
        return $row !== null;
    }

    // ═══════════════════════════════════════════════════════
    // آماده برای مالی
    // ═══════════════════════════════════════════════════════

    public static function pendingForFinance(
        ?string $from = null,
        ?string $to = null,
        ?int $restaurantId = null
    ): array {
        $sql = "SELECT cr.*,
                       e.first_name, e.last_name, e.national_id, e.personnel_code,
                       r.name AS restaurant_name, r.phone AS restaurant_phone,
                       rl.letter_number
                FROM consumption_records cr
                LEFT JOIN employees e         ON e.id = cr.employee_id
                LEFT JOIN restaurants r       ON r.id = cr.restaurant_id
                LEFT JOIN referral_letters rl ON rl.id = cr.referral_letter_id
                WHERE cr.deleted_at IS NULL
                  AND cr.status = 'confirmed'
                  AND NOT EXISTS (
                      SELECT 1 FROM finance_batch_items fbi
                      WHERE fbi.consumption_record_id = cr.id
                  )";

        $params = [];
        if ($from) { $sql .= " AND cr.visit_date >= :from"; $params['from'] = $from; }
        if ($to)   { $sql .= " AND cr.visit_date <= :to";   $params['to'] = $to; }
        if ($restaurantId) {
            $sql .= " AND cr.restaurant_id = :rid";
            $params['rid'] = $restaurantId;
        }

        $sql .= " ORDER BY cr.visit_date ASC";

        return Database::select($sql, $params);
    }

    // ═══════════════════════════════════════════════════════
    // لیست با فیلتر + Sort + Pagination
    // ═══════════════════════════════════════════════════════

    public static function listWithFilters(
        string $status = '',
        ?int $restaurantId = null,
        ?string $from = null,
        ?string $to = null,
        int    $page = 1,
        string $sort = 'visit_date',
        string $dir  = 'desc'
    ): array {
        $cond = [];
        $params = [];

        if ($status !== '') {
            $cond[] = "cr.status = :st";
            $params['st'] = $status;
        }
        if ($restaurantId) {
            $cond[] = "cr.restaurant_id = :rid";
            $params['rid'] = $restaurantId;
        }
        if ($from) {
            $cond[] = "cr.visit_date >= :from";
            $params['from'] = $from;
        }
        if ($to) {
            $cond[] = "cr.visit_date <= :to";
            $params['to'] = $to;
        }

        $whereSql = implode(' AND ', $cond);
        $page = max(1, $page);
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        // ───── Sort ─────
        if (!in_array($sort, self::$allowedOrder, true)) {
            $sort = 'visit_date';
        }
        $sortDir = strtolower($dir) === 'asc' ? 'ASC' : 'DESC';
        $orderBy = "cr.{$sort} {$sortDir} NULLS LAST";

        // ───── شمارش ─────
        $totalRow = Database::selectOne(
            "SELECT COUNT(*) AS c FROM consumption_records cr
             WHERE cr.deleted_at IS NULL" . ($whereSql ? " AND ({$whereSql})" : ''),
            $params
        );
        $total = (int) ($totalRow['c'] ?? 0);

        // ───── داده ─────
        $rows = Database::select(
            "SELECT cr.*,
                    e.first_name, e.last_name, e.personnel_code,
                    r.name AS restaurant_name,
                    rl.letter_number, rl.issue_date, rl.total_amount_snapshot,
                    EXISTS (
                        SELECT 1 FROM finance_batch_items fbi
                        WHERE fbi.consumption_record_id = cr.id
                    ) AS in_batch
             FROM consumption_records cr
             LEFT JOIN employees       e  ON e.id  = cr.employee_id
             LEFT JOIN restaurants     r  ON r.id  = cr.restaurant_id
             LEFT JOIN referral_letters rl ON rl.id = cr.referral_letter_id
             WHERE cr.deleted_at IS NULL" . ($whereSql ? " AND ({$whereSql})" : '') . "
             ORDER BY {$orderBy}
             LIMIT {$perPage} OFFSET {$offset}",
            $params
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

    // ═══════════════════════════════════════════════════════
    // آمار
    // ═══════════════════════════════════════════════════════

    public static function confirmedCount(): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS c FROM consumption_records
             WHERE status = 'confirmed' AND deleted_at IS NULL"
        );
        return (int) ($row['c'] ?? 0);
    }
}