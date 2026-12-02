<?php
namespace App\Models;

use App\Database;

class User extends BaseModel
{
    protected static string $table = 'users';
    protected static bool   $softDeletes = true;

    protected static array $allowedOrder = [
        'id', 'username', 'name', 'full_name', 'role', 'is_active',
        'last_login_at', 'created_at', 'updated_at',
    ];

    // ═══════════════════════════════════════════════════════
    // یافتن
    // ═══════════════════════════════════════════════════════

    public static function findByUsername(string $username): ?array
    {
        return Database::selectOne(
            "SELECT * FROM users WHERE username = :u AND deleted_at IS NULL LIMIT 1",
            ['u' => $username]
        );
    }

    public static function findByEmail(string $email): ?array
    {
        return Database::selectOne(
            "SELECT * FROM users WHERE email = :e AND deleted_at IS NULL LIMIT 1",
            ['e' => $email]
        );
    }

    // ═══════════════════════════════════════════════════════
    // ورود
    // ═══════════════════════════════════════════════════════

    public static function updateLastLogin(int $id, string $ip): void
    {
        Database::execute(
            "UPDATE users SET
                last_login_at = NOW(),
                last_login_ip = :ip,
                failed_attempts = 0,
                locked_until = NULL
             WHERE id = :id",
            ['ip' => $ip, 'id' => $id]
        );
    }

    public static function incrementFailed(int $id): int
    {
        $row = Database::selectOne(
            "UPDATE users SET failed_attempts = failed_attempts + 1
             WHERE id = :id
             RETURNING failed_attempts",
            ['id' => $id]
        );
        return (int) ($row['failed_attempts'] ?? 0);
    }

    public static function lock(int $id, int $minutes): void
    {
        Database::execute(
            "UPDATE users SET
                failed_attempts = 0,
                locked_until = NOW() + INTERVAL '1 minute' * :m
             WHERE id = :id",
            ['m' => $minutes, 'id' => $id]
        );
    }

    public static function unlock(int $id): void
    {
        Database::execute(
            "UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = :id",
            ['id' => $id]
        );
    }

    public static function isLocked(array $user): bool
    {
        if (empty($user['locked_until'])) return false;
        return strtotime($user['locked_until']) > time();
    }

    // ═══════════════════════════════════════════════════════
    // لیست با فیلتر + Sort + Pagination
    // ═══════════════════════════════════════════════════════

    public static function allWithPaginate(
        string $search = '',
        string $role = '',
        int    $page = 1,
        string $sort = 'created_at',
        string $dir  = 'desc'
    ): array {
        $cond = [];
        $params = [];

        if ($search !== '') {
            $search = digits_to_latin(fa_normalize($search));
            $cond[] = "(username ILIKE :s OR full_name ILIKE :s OR name ILIKE :s OR email ILIKE :s)";
            $params['s'] = '%' . $search . '%';
        }

        if ($role !== '') {
            $cond[] = "role = :r";
            $params['r'] = $role;
        }

        $whereSql = implode(' AND ', $cond);

        // ───── Sort ─────
        if (!in_array($sort, self::$allowedOrder, true)) {
            $sort = 'created_at';
        }
        $sortDir = strtolower($dir) === 'asc' ? 'ASC' : 'DESC';
        $orderBy = "{$sort} {$sortDir} NULLS LAST";

        return self::paginate($whereSql, $params, $orderBy, $page, 20);
    }

    // ═══════════════════════════════════════════════════════
    // رمز عبور
    // ═══════════════════════════════════════════════════════

    public static function updatePassword(int $id, string $plainPassword): void
    {
        Database::execute(
            "UPDATE users SET password = :p, updated_at = NOW() WHERE id = :id",
            [
                'p'  => password_hash($plainPassword, PASSWORD_BCRYPT, ['cost' => 12]),
                'id' => $id,
            ]
        );
    }
}