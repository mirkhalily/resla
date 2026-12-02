<?php
namespace App\Models;

use App\Database;

abstract class BaseModel
{
    protected static string $table = '';
    protected static string $pk    = 'id';
    protected static bool   $softDeletes = false;
    protected static bool   $timestamps  = true;
    protected static array  $allowedOrder = [];

    public static function table(): string { return static::$table; }

    // ═══════════════════════════════════════════════════
    // عملیات پایه
    // ═══════════════════════════════════════════════════

    public static function find(int $id): ?array
    {
        $sql = 'SELECT * FROM ' . static::$table . ' WHERE ' . static::$pk . ' = :id';
        if (static::$softDeletes) {
            $sql .= ' AND deleted_at IS NULL';
        }
        return Database::selectOne($sql, ['id' => $id]);
    }

    public static function findBy(string $column, mixed $value): ?array
    {
        $column = self::safeColumn($column);
        if ($column === null) {
            throw new \InvalidArgumentException("Column not allowed: {$column}");
        }

        $sql = 'SELECT * FROM ' . static::$table . " WHERE {$column} = :v";
        if (static::$softDeletes) {
            $sql .= ' AND deleted_at IS NULL';
        }
        $sql .= ' LIMIT 1';

        return Database::selectOne($sql, ['v' => $value]);
    }

    public static function create(array $data): int
    {
        $data = self::filterColumns($data);

        if (empty($data)) {
            throw new \InvalidArgumentException('داده‌ای برای درج وجود ندارد.');
        }

        $columns = array_keys($data);
        $placeholders = array_map(fn($c) => ':' . $c, $columns);

        $sql = 'INSERT INTO ' . static::$table
             . ' (' . implode(', ', $columns) . ')'
             . ' VALUES (' . implode(', ', $placeholders) . ')'
             . ' RETURNING ' . static::$pk;

        return Database::insertReturningId($sql, $data);
    }

    public static function update(int $id, array $data): bool
    {
        $data = self::filterColumns($data);

        if (empty($data)) return false;

        if (static::$timestamps) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }

        $sets = implode(', ', array_map(fn($c) => "{$c} = :{$c}", array_keys($data)));
        $sql = 'UPDATE ' . static::$table . " SET {$sets} WHERE " . static::$pk . ' = :__pk';

        $data['__pk'] = $id;
        return Database::execute($sql, $data) > 0;
    }

    public static function delete(int $id): bool
    {
        if (static::$softDeletes) {
            return Database::execute(
                'UPDATE ' . static::$table . ' SET deleted_at = NOW() WHERE ' . static::$pk . ' = :id',
                ['id' => $id]
            ) > 0;
        }
        return Database::execute(
            'DELETE FROM ' . static::$table . ' WHERE ' . static::$pk . ' = :id',
            ['id' => $id]
        ) > 0;
    }

    // ═══════════════════════════════════════════════════
    // Pagination
    // ═══════════════════════════════════════════════════

    public static function paginate(
        string $whereSql = '',
        array  $params = [],
        string $orderBy = '',
        int    $page = 1,
        int    $perPage = 20
    ): array {
        $page    = max(1, $page);
        $perPage = max(1, min(200, $perPage));
        $offset  = ($page - 1) * $perPage;

        $where = '';
        $conditions = [];
        if (static::$softDeletes) {
            $conditions[] = 'deleted_at IS NULL';
        }
        if (trim($whereSql) !== '') {
            $conditions[] = '(' . $whereSql . ')';
        }
        if (!empty($conditions)) {
            $where = 'WHERE ' . implode(' AND ', $conditions);
        }

        $order = self::sanitizeOrder($orderBy);

        $totalRow = Database::selectOne(
            'SELECT COUNT(*) AS c FROM ' . static::$table . " {$where}",
            $params
        );
        $total = (int) ($totalRow['c'] ?? 0);

        $rows = Database::select(
            'SELECT * FROM ' . static::$table . " {$where} ORDER BY {$order} LIMIT {$perPage} OFFSET {$offset}",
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

    // ═══════════════════════════════════════════════════
    // Helpers
    // ═══════════════════════════════════════════════════

    protected static function filterColumns(array $data): array
    {
        $result = [];
        foreach ($data as $key => $value) {
            $key = (string) $key;
            if (str_starts_with($key, '_')) continue;
            if (is_bool($value)) {
                $result[$key] = $value ? 'true' : 'false';
                continue;
            }
            $result[$key] = $value;
        }
        return $result;
    }

    protected static function safeColumn(string $column): ?string
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $column)) {
            return null;
        }
        return $column;
    }

    /**
     * پاکسازی ORDER BY — پشتیبانی از "col", "col ASC", "col ASC NULLS LAST"
     */
    protected static function sanitizeOrder(string $orderBy): string
    {
        $orderBy = trim($orderBy);

        if ($orderBy === '') {
            return static::$pk . ' DESC';
        }

        if (!preg_match(
            '/^([a-zA-Z_][a-zA-Z0-9_]*)(\s+(ASC|DESC))?(\s+NULLS\s+(FIRST|LAST))?$/i',
            $orderBy,
            $m
        )) {
            return static::$pk . ' DESC';
        }

        $col = $m[1];
        if (!empty(static::$allowedOrder) && !in_array($col, static::$allowedOrder, true)) {
            return static::$pk . ' DESC';
        }

        $dir   = strtoupper($m[3] ?? 'DESC');
        $nulls = isset($m[5]) ? ' NULLS ' . strtoupper($m[5]) : ' NULLS LAST';

        return "{$col} {$dir}{$nulls}";
    }
}