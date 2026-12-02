<?php
namespace App\Models;

use App\Database;

class FinanceBatch extends BaseModel
{
    protected static string $table = 'finance_batches';

    protected static array $allowedOrder = [
        'id', 'batch_number', 'period_from', 'period_to',
        'total_amount', 'item_count', 'status', 'exported_at',
        'sent_to_finance_at', 'created_at',
    ];

    // ═══════════════════════════════════════════════════════
    // یافتن
    // ═══════════════════════════════════════════════════════

    public static function withItems(int $id): ?array
    {
        $batch = self::find($id);
        if (!$batch) return null;

        $batch['items'] = Database::select(
            "SELECT * FROM finance_batch_items
             WHERE finance_batch_id = :id
             ORDER BY id",
            ['id' => $id]
        );

        return $batch;
    }

    public static function countInYear(int $year): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS c FROM finance_batches
             WHERE EXTRACT(YEAR FROM exported_at) = :y",
            ['y' => $year]
        );
        return (int) ($row['c'] ?? 0);
    }

    public static function draftCount(): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS c FROM finance_batches WHERE status = 'draft'"
        );
        return (int) ($row['c'] ?? 0);
    }

    // ═══════════════════════════════════════════════════════
    // لیست با فیلتر + Sort + Pagination
    // ═══════════════════════════════════════════════════════

    public static function listWithFilters(
        string $status = '',
        ?string $from = null,
        ?string $to = null,
        int    $page = 1,
        string $sort = 'exported_at',
        string $dir  = 'desc'
    ): array {
        $cond = [];
        $params = [];

        if ($status !== '') {
            $cond[] = "fb.status = :st";
            $params['st'] = $status;
        }
        if ($from) {
            $cond[] = "fb.exported_at >= :from";
            $params['from'] = $from;
        }
        if ($to) {
            $cond[] = "fb.exported_at <= :to::date + INTERVAL '1 day'";
            $params['to'] = $to;
        }

        $whereSql = implode(' AND ', $cond);
        $page = max(1, $page);
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        // ───── Sort ─────
        if (!in_array($sort, self::$allowedOrder, true)) {
            $sort = 'exported_at';
        }
        $sortDir = strtolower($dir) === 'asc' ? 'ASC' : 'DESC';
        $orderBy = "fb.{$sort} {$sortDir} NULLS LAST";

        // ───── شمارش ─────
        $totalRow = Database::selectOne(
            "SELECT COUNT(*) AS c FROM finance_batches fb"
            . ($whereSql ? " WHERE {$whereSql}" : ''),
            $params
        );
        $total = (int) ($totalRow['c'] ?? 0);

        // ───── داده ─────
        $rows = Database::select(
            "SELECT fb.*, u.full_name AS exporter_name
             FROM finance_batches fb
             LEFT JOIN users u ON u.id = fb.exported_by"
            . ($whereSql ? " WHERE {$whereSql}" : '')
            . " ORDER BY {$orderBy}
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
    // آیتم‌ها
    // ═══════════════════════════════════════════════════════

    public static function addItem(int $batchId, array $item): void
    {
        Database::execute(
            "INSERT INTO finance_batch_items
                (finance_batch_id, consumption_record_id, amount_snapshot,
                 employee_name_snapshot, national_id_snapshot,
                 personnel_code_snapshot, restaurant_name_snapshot)
             VALUES (:bid, :cid, :amt, :emp, :nid, :pcode, :rest)",
            [
                'bid'   => $batchId,
                'cid'   => $item['consumption_record_id'],
                'amt'   => $item['amount_snapshot'],
                'emp'   => $item['employee_name_snapshot'] ?? null,
                'nid'   => $item['national_id_snapshot'] ?? null,
                'pcode' => $item['personnel_code_snapshot'] ?? null,
                'rest'  => $item['restaurant_name_snapshot'] ?? null,
            ]
        );
    }

    // ═══════════════════════════════════════════════════════
    // آمار
    // ═══════════════════════════════════════════════════════

    public static function sentCount(): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS c FROM finance_batches WHERE status = 'sent'"
        );
        return (int) ($row['c'] ?? 0);
    }
}