<?php
namespace App\Models;

use App\Database;

class ReferralLetter extends BaseModel
{
    protected static string $table = 'referral_letters';
    protected static bool   $softDeletes = true;

    protected static array $allowedOrder = [
        'id', 'letter_number', 'issue_date', 'status',
        'total_amount_snapshot', 'employee_name_snapshot', 'created_at',
    ];

    // ═══════════════════════════════════════════════════════
    // یافتن
    // ═══════════════════════════════════════════════════════

    /**
     * آخرین نامه‌ی معتبر کارمند در N روز گذشته (legacy — برای دوره‌های بدون period_id)
     */
    public static function lastForEmployee(int $employeeId, int $days): ?array
    {
        return Database::selectOne(
            "SELECT * FROM referral_letters
             WHERE employee_id = :id
               AND deleted_at IS NULL
               AND status IN ('issued','printed')
               AND issue_date >= NOW() - INTERVAL '1 day' * :days
             ORDER BY issue_date DESC
             LIMIT 1",
            ['id' => $employeeId, 'days' => $days]
        );
    }

    /**
     * نامه با تمام جزئیات
     */
    public static function withDetails(int $id): ?array
    {
        return Database::selectOne(
            "SELECT rl.*,
                    e.first_name, e.last_name,
                    r.name AS restaurant_name,
                    r.address AS restaurant_address,
                    r.phone AS restaurant_phone,
                    u.full_name AS issuer_name,
                    u.username AS issuer_username,
                    EXISTS (
                        SELECT 1 FROM consumption_records cr
                        WHERE cr.referral_letter_id = rl.id AND cr.deleted_at IS NULL
                    ) AS has_consumption
             FROM referral_letters rl
             LEFT JOIN employees   e ON e.id = rl.employee_id
             LEFT JOIN restaurants r ON r.id = rl.restaurant_id
             LEFT JOIN users       u ON u.id = rl.issued_by
             WHERE rl.id = :id AND rl.deleted_at IS NULL",
            ['id' => $id]
        );
    }

    public static function monthlyCount(): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS c FROM referral_letters
             WHERE deleted_at IS NULL
               AND issue_date >= date_trunc('month', NOW())"
        );
        return (int) ($row['c'] ?? 0);
    }

    // ═══════════════════════════════════════════════════════
    // لیست با فیلتر + Sort + Pagination
    // ═══════════════════════════════════════════════════════

    public static function listWithFilters(
        string $search = '',
        string $status = '',
        ?string $from = null,
        ?string $to = null,
        int    $page = 1,
        string $sort = 'issue_date',
        string $dir  = 'desc'
    ): array {
        $cond = [];
        $params = [];

        if ($search !== '') {
            $search = digits_to_latin(fa_normalize($search));

            $orClauses = [
                'rl.letter_number ILIKE :s',
                'rl.employee_name_snapshot ILIKE :s',
                'rl.personnel_code_snapshot ILIKE :s',
            ];
            $params['s'] = '%' . $search . '%';

            $digitsOnly = preg_replace('/\D/', '', $search);
            if ($digitsOnly !== '') {
                $orClauses[] = 'rl.national_id_snapshot LIKE :snum';
                $params['snum'] = '%' . $digitsOnly . '%';
            }

            $cond[] = '(' . implode(' OR ', $orClauses) . ')';
        }

        if ($status !== '') {
            $cond[] = "rl.status = :st";
            $params['st'] = $status;
        }

        if ($from) {
            $cond[] = "rl.issue_date >= :from";
            $params['from'] = $from;
        }
        if ($to) {
            $cond[] = "rl.issue_date <= :to::date + INTERVAL '1 day'";
            $params['to'] = $to;
        }

        $whereSql = implode(' AND ', $cond);
        $page = max(1, $page);
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        // ───── Sort ─────
        if (!in_array($sort, self::$allowedOrder, true)) {
            $sort = 'issue_date';
        }
        $sortDir = strtolower($dir) === 'asc' ? 'ASC' : 'DESC';
        $orderBy = "rl.{$sort} {$sortDir} NULLS LAST";

        // ───── شمارش ─────
        $totalRow = Database::selectOne(
            "SELECT COUNT(*) AS c FROM referral_letters rl
             WHERE rl.deleted_at IS NULL" . ($whereSql ? " AND ({$whereSql})" : ''),
            $params
        );
        $total = (int) ($totalRow['c'] ?? 0);

        // ───── داده ─────
        $rows = Database::select(
            "SELECT rl.*, r.name AS restaurant_name,
                    EXISTS (
                        SELECT 1 FROM consumption_records cr
                        WHERE cr.referral_letter_id = rl.id AND cr.deleted_at IS NULL
                    ) AS has_consumption
             FROM referral_letters rl
             LEFT JOIN restaurants r ON r.id = rl.restaurant_id
             WHERE rl.deleted_at IS NULL" . ($whereSql ? " AND ({$whereSql})" : '') . "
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
    // لیست به تفکیک کارمند / رستوران
    // ═══════════════════════════════════════════════════════

    public static function listByEmployee(
        int $employeeId,
        int $page = 1,
        string $sort = 'issue_date',
        string $dir  = 'desc'
    ): array {
        $page = max(1, $page);
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $allowedSort = ['letter_number', 'issue_date', 'status', 'total_amount_snapshot', 'created_at'];
        if (!in_array($sort, $allowedSort, true)) $sort = 'issue_date';
        $sortDir = strtolower($dir) === 'asc' ? 'ASC' : 'DESC';
        $orderBy = "rl.{$sort} {$sortDir} NULLS LAST";

        $totalRow = Database::selectOne(
            "SELECT COUNT(*) AS c FROM referral_letters
             WHERE employee_id = :eid AND deleted_at IS NULL",
            ['eid' => $employeeId]
        );
        $total = (int) ($totalRow['c'] ?? 0);

        $rows = Database::select(
            "SELECT rl.*, r.name AS restaurant_name,
                    EXISTS (
                        SELECT 1 FROM consumption_records cr
                        WHERE cr.referral_letter_id = rl.id AND cr.deleted_at IS NULL
                    ) AS has_consumption,
                    fb.id AS batch_id,
                    fb.batch_number,
                    fb.sent_to_finance_at,
                    fb.status AS batch_status
             FROM referral_letters rl
             LEFT JOIN restaurants r ON r.id = rl.restaurant_id
             LEFT JOIN consumption_records cr ON cr.referral_letter_id = rl.id AND cr.deleted_at IS NULL
             LEFT JOIN finance_batch_items fbi ON fbi.consumption_record_id = cr.id
             LEFT JOIN finance_batches fb ON fb.id = fbi.finance_batch_id
             WHERE rl.employee_id = :eid AND rl.deleted_at IS NULL
             ORDER BY {$orderBy}
             LIMIT {$perPage} OFFSET {$offset}",
            ['eid' => $employeeId]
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

    public static function listByRestaurant(
        int $restaurantId,
        int $page = 1,
        string $sort = 'issue_date',
        string $dir  = 'desc'
    ): array {
        $page = max(1, $page);
        $perPage = 20;
        $offset = ($page - 1) * $perPage;

        $allowedSort = ['letter_number', 'issue_date', 'status', 'total_amount_snapshot', 'created_at'];
        if (!in_array($sort, $allowedSort, true)) $sort = 'issue_date';
        $sortDir = strtolower($dir) === 'asc' ? 'ASC' : 'DESC';
        $orderBy = "rl.{$sort} {$sortDir} NULLS LAST";

        $totalRow = Database::selectOne(
            "SELECT COUNT(*) AS c FROM referral_letters
             WHERE restaurant_id = :rid AND deleted_at IS NULL",
            ['rid' => $restaurantId]
        );
        $total = (int) ($totalRow['c'] ?? 0);

        $rows = Database::select(
            "SELECT rl.*,
                    EXISTS (
                        SELECT 1 FROM consumption_records cr
                        WHERE cr.referral_letter_id = rl.id AND cr.deleted_at IS NULL
                    ) AS has_consumption
             FROM referral_letters rl
             WHERE rl.restaurant_id = :rid AND rl.deleted_at IS NULL
             ORDER BY {$orderBy}
             LIMIT {$perPage} OFFSET {$offset}",
            ['rid' => $restaurantId]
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
    // چاپ مجدد
    // ═══════════════════════════════════════════════════════

    public static function getReprints(int $letterId): array
    {
        return Database::select(
            "SELECT lr.*, u.full_name AS user_name, u.username
             FROM letter_reprints lr
             LEFT JOIN users u ON u.id = lr.reprinted_by
             WHERE lr.referral_letter_id = :id
             ORDER BY lr.reprinted_at DESC",
            ['id' => $letterId]
        );
    }

    // ═══════════════════════════════════════════════════════
    // جستجو
    // ═══════════════════════════════════════════════════════

    public static function searchUnused(string $term, int $limit = 15): array
    {
        $term = trim($term);
        if ($term === '') return [];

        $term = digits_to_latin(fa_normalize($term));
        $like  = '%' . $term . '%';
        $limit = max(1, min(50, $limit));

        $orClauses = [
            'rl.employee_name_snapshot ILIKE :t',
            'rl.personnel_code_snapshot ILIKE :t',
            'rl.letter_number ILIKE :t',
        ];
        $params = ['t' => $like];

        $digitsOnly = preg_replace('/\D/', '', $term);
        if ($digitsOnly !== '') {
            $orClauses[] = 'rl.national_id_snapshot LIKE :tnum';
            $params['tnum'] = '%' . $digitsOnly . '%';
        }

        $where = '(' . implode(' OR ', $orClauses) . ')';

        return Database::select(
            "SELECT rl.id, rl.letter_number, rl.employee_name_snapshot,
                    rl.national_id_snapshot, rl.personnel_code_snapshot,
                    rl.total_amount_snapshot, rl.issue_date,
                    r.name AS restaurant_name
             FROM referral_letters rl
             LEFT JOIN restaurants r ON r.id = rl.restaurant_id
             WHERE rl.deleted_at IS NULL
               AND rl.status IN ('issued','printed')
               AND NOT EXISTS (
                   SELECT 1 FROM consumption_records cr
                   WHERE cr.referral_letter_id = rl.id AND cr.deleted_at IS NULL
               )
               AND {$where}
             ORDER BY rl.issue_date DESC
             LIMIT {$limit}",
            $params
        );
    }

    public static function isUsable(int $id): bool
    {
        $row = Database::selectOne(
            "SELECT 1 AS x FROM referral_letters rl
             WHERE rl.id = :id
               AND rl.deleted_at IS NULL
               AND rl.status IN ('issued','printed')
               AND NOT EXISTS (
                   SELECT 1 FROM consumption_records cr
                   WHERE cr.referral_letter_id = rl.id AND cr.deleted_at IS NULL
               )
             LIMIT 1",
            ['id' => $id]
        );
        return $row !== null;
    }
}