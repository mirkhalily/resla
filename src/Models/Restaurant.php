<?php
namespace App\Models;

use App\Database;

class Restaurant extends BaseModel
{
    protected static string $table = 'restaurants';
    protected static bool   $softDeletes = true;

    protected static array $allowedOrder = [
        'id', 'name', 'address', 'phone', 'is_active',
        'created_at', 'updated_at',
    ];

    // ═══════════════════════════════════════════════════════
    // لیست فعال
    // ═══════════════════════════════════════════════════════

    public static function active(): array
    {
        return Database::select(
            "SELECT * FROM restaurants
             WHERE is_active = TRUE AND deleted_at IS NULL
             ORDER BY name ASC"
        );
    }

    // ═══════════════════════════════════════════════════════
    // لیست با فیلتر + Sort + Pagination
    // ═══════════════════════════════════════════════════════

    public static function allWithPaginate(
        string $search = '',
        ?bool  $active = null,
        int    $page = 1,
        string $sort = 'name',
        string $dir  = 'asc'
    ): array {
        $cond = [];
        $params = [];

        if ($search !== '') {
            $search = digits_to_latin(fa_normalize($search));
            $cond[] = "(name ILIKE :s OR phone LIKE :s OR address ILIKE :s)";
            $params['s'] = '%' . $search . '%';
        }

        if ($active !== null) {
            $cond[] = "is_active = " . ($active ? 'TRUE' : 'FALSE');
        }

        $whereSql = implode(' AND ', $cond);

        // ───── Sort ─────
        if (!in_array($sort, self::$allowedOrder, true)) {
            $sort = 'name';
        }
        $sortDir = strtolower($dir) === 'desc' ? 'DESC' : 'ASC';
        $orderBy = "{$sort} {$sortDir} NULLS LAST";

        return self::paginate($whereSql, $params, $orderBy, $page, 20);
    }

    // ═══════════════════════════════════════════════════════
    // کمکی
    // ═══════════════════════════════════════════════════════

    public static function countReferrals(int $restaurantId): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS c
             FROM referral_letters
             WHERE restaurant_id = :rid AND deleted_at IS NULL",
            ['rid' => $restaurantId]
        );
        return (int) ($row['c'] ?? 0);
    }
}