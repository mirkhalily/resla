<?php
namespace App\Models;

use App\Database;

class ImportLog extends BaseModel
{
    protected static string $table = 'import_logs';
    protected static bool   $timestamps = false;

    public static function latest(int $limit = 10): array
    {
        $limit = max(1, min(50, $limit));
        return Database::select(
            "SELECT il.*, u.full_name AS user_name, u.username
             FROM import_logs il
             LEFT JOIN users u ON u.id = il.imported_by
             ORDER BY il.imported_at DESC
             LIMIT {$limit}"
        );
    }

    public static function record(array $data): int
    {
        return self::create([
            'imported_by'  => $data['imported_by'],
            'file_name'    => $data['file_name'],
            'total_rows'   => $data['total_rows'],
            'success_rows' => $data['success_rows'],
            'failed_rows'  => $data['failed_rows'],
            'errors'       => !empty($data['errors']) ? json_encode($data['errors'], JSON_UNESCAPED_UNICODE) : null,
            'imported_at'  => date('Y-m-d H:i:s'),
        ]);
    }
}