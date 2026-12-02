<?php
namespace App\Models;

use App\Database;

class Employee extends BaseModel
{
    protected static string $table = 'employees';
    protected static bool   $softDeletes = true;

    protected static array $allowedOrder = [
        'id', 'gender', 'first_name', 'last_name', 'national_id', 'personnel_code',
        'family_count', 'phone', 'workplace', 'cooperation_type',
        'is_active', 'created_at', 'updated_at',
    ];

    // ═══════════════════════════════════════════════════════
    // جنسیت — برچسب فارسی
    // ═══════════════════════════════════════════════════════

    public static function genderLabel(?string $gender): string
    {
        return match ($gender) {
            'male'   => 'مرد',
            'female' => 'زن',
            default  => '—',
        };
    }

    public static function genderTitle(?string $gender): string
    {
        return match ($gender) {
            'male'   => 'آقای',
            'female' => 'خانم',
            default  => '',
        };
    }

    // ═══════════════════════════════════════════════════════
    // جستجو
    // ═══════════════════════════════════════════════════════

    public static function search(string $term, int $limit = 15): array
    {
        $term = trim($term);
        if ($term === '') return [];

        $term = digits_to_latin(fa_normalize($term));

        $like  = '%' . $term . '%';
        $limit = max(1, min(50, $limit));

        $orClauses = [
            'first_name ILIKE :t',
            'last_name ILIKE :t',
            "(first_name || ' ' || last_name) ILIKE :t",
            "(last_name || ' ' || first_name) ILIKE :t",
            'personnel_code ILIKE :t',
        ];
        $params = ['t' => $like];

        $digitsOnly = preg_replace('/\D/', '', $term);
        if ($digitsOnly !== '') {
            $orClauses[] = 'national_id LIKE :tnum';
            $params['tnum'] = '%' . $digitsOnly . '%';
        }

        $where = '(' . implode(' OR ', $orClauses) . ')';

        return Database::select(
            "SELECT id, gender, first_name, last_name, national_id, personnel_code,
                    family_count, workplace, cooperation_type, department
             FROM employees
             WHERE deleted_at IS NULL
               AND is_active = TRUE
               AND {$where}
             ORDER BY last_name, first_name
             LIMIT {$limit}",
            $params
        );
    }

    // ═══════════════════════════════════════════════════════
    // یافتن
    // ═══════════════════════════════════════════════════════

    public static function findByNationalId(string $nid): ?array
    {
        return Database::selectOne(
            "SELECT * FROM employees WHERE national_id = :nid AND deleted_at IS NULL",
            ['nid' => $nid]
        );
    }

    public static function findByPersonnelCode(string $code): ?array
    {
        return Database::selectOne(
            "SELECT * FROM employees WHERE personnel_code = :c AND deleted_at IS NULL",
            ['c' => $code]
        );
    }

    public static function activeCount(): int
    {
        $row = Database::selectOne(
            "SELECT COUNT(*) AS c FROM employees WHERE is_active = TRUE AND deleted_at IS NULL"
        );
        return (int) ($row['c'] ?? 0);
    }

    // ═══════════════════════════════════════════════════════
    // لیست با فیلتر + Sort
    // ═══════════════════════════════════════════════════════

    public static function allWithPaginate(
        array  $filters = [],
        int    $page = 1,
        string $sort = 'created_at',
        string $dir  = 'desc'
    ): array {
        $cond = [];
        $params = [];

        // جستجوی کلی
        if (!empty($filters['q'])) {
            $search = digits_to_latin(fa_normalize((string) $filters['q']));

            $orClauses = [
                'first_name ILIKE :q_1',
                'last_name ILIKE :q_1',
                "(first_name || ' ' || last_name) ILIKE :q_1",
                'personnel_code ILIKE :q_1',
            ];
            $params['q_1'] = '%' . $search . '%';

            $digitsOnly = preg_replace('/\D/', '', $search);
            if ($digitsOnly !== '') {
                $orClauses[] = 'national_id LIKE :q_2';
                $params['q_2'] = '%' . $digitsOnly . '%';
            }

            $cond[] = '(' . implode(' OR ', $orClauses) . ')';
        }

        // فیلترهای متنی
        $textFilters = [
            'first_name', 'last_name', 'national_id',
            'personnel_code', 'phone', 'workplace', 'cooperation_type',
        ];

        foreach ($textFilters as $field) {
            if (isset($filters[$field]) && $filters[$field] !== '') {
                $value = digits_to_latin(fa_normalize((string) $filters[$field]));
                $cond[] = "{$field} ILIKE :f_{$field}";
                $params["f_{$field}"] = '%' . $value . '%';
            }
        }

        // فیلتر جنسیت (exact match)
        if (isset($filters['gender']) && in_array($filters['gender'], ['male', 'female'], true)) {
            $cond[] = "gender = :gender";
            $params['gender'] = $filters['gender'];
        }

        // بازه‌ی family_count
        if (isset($filters['family_count_from']) && $filters['family_count_from'] !== '') {
            $cond[] = "family_count >= :fc_from";
            $params['fc_from'] = max(1, (int) $filters['family_count_from']);
        }
        if (isset($filters['family_count_to']) && $filters['family_count_to'] !== '') {
            $cond[] = "family_count <= :fc_to";
            $params['fc_to'] = max(1, (int) $filters['family_count_to']);
        }

        // is_active
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $cond[] = "is_active = " . ($filters['is_active'] === '1' ? 'TRUE' : 'FALSE');
        }

        $whereSql = implode(' AND ', $cond);

        if (!in_array($sort, self::$allowedOrder, true)) {
            $sort = 'created_at';
        }
        $sortDir = strtolower($dir) === 'asc' ? 'ASC' : 'DESC';
        $orderBy = "{$sort} {$sortDir} NULLS LAST";

        return self::paginate($whereSql, $params, $orderBy, $page, 20);
    }

    // ═══════════════════════════════════════════════════════
    // Upsert
    // ═══════════════════════════════════════════════════════

    public static function upsertByNationalId(array $data, ?int $byUserId = null): array
    {
        $existing = self::findByNationalId($data['national_id']);

        if ($existing) {
            $id = (int) $existing['id'];
            self::update($id, [
                'gender'           => $data['gender'] ?? $existing['gender'] ?? null,
                'first_name'       => $data['first_name'],
                'last_name'        => $data['last_name'],
                'personnel_code'   => $data['personnel_code'] ?? $existing['personnel_code'] ?? null,
                'family_count'     => max(1, (int) ($data['family_count'] ?? 1)),
                'phone'            => $data['phone'] ?? null,
                'workplace'        => $data['workplace'] ?? null,
                'cooperation_type' => $data['cooperation_type'] ?? null,
                'is_active'        => true,
                'updated_by'       => $byUserId,
            ]);
            return ['created' => false, 'id' => $id];
        }

        $data['family_count'] = max(1, (int) ($data['family_count'] ?? 1));
        $data['is_active']    = true;
        $data['created_by']   = $byUserId;
        $data['updated_by']   = $byUserId;
        $id = self::create($data);
        return ['created' => true, 'id' => $id];
    }

    // ═══════════════════════════════════════════════════════
    // کمکی
    // ═══════════════════════════════════════════════════════

    public static function fullName(array $e): string
    {
        return trim(($e['first_name'] ?? '') . ' ' . ($e['last_name'] ?? ''));
    }

    public static function fullNameWithTitle(array $e): string
    {
        $title = self::genderTitle($e['gender'] ?? null);
        $name  = self::fullName($e);
        return trim($title . ' ' . $name);
    }
}