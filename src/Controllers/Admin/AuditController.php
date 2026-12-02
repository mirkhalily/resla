<?php
namespace App\Controllers\Admin;

use App\Database;
use App\JalaliDate;

class AuditController
{
    public function index(): void
    {
        $action = trim((string) get('action', ''));
        $actor  = get('actor_id', '');
        $from   = (string) get('from', '');
        $to     = (string) get('to', '');
        $page   = max(1, (int) get('page', 1));

        $cond = [];
        $params = [];

        if ($action !== '') {
            $cond[] = "a.action ILIKE :action";
            $params['action'] = '%' . $action . '%';
        }
        if ($actor !== '' && is_numeric($actor)) {
            $cond[] = "a.actor_id = :actor";
            $params['actor'] = (int) $actor;
        }
        if ($from !== '') {
            $cond[] = "a.created_at >= :from";
            $params['from'] = $from;
        }
        if ($to !== '') {
            $cond[] = "a.created_at <= :to::date + INTERVAL '1 day'";
            $params['to'] = $to;
        }

        $whereSql = empty($cond) ? '' : 'WHERE ' . implode(' AND ', $cond);
        $offset = ($page - 1) * 50;

        $totalRow = Database::selectOne(
            "SELECT COUNT(*) AS c FROM audit_logs a {$whereSql}",
            $params
        );
        $total = (int) ($totalRow['c'] ?? 0);

        $logs = Database::select(
            "SELECT a.*, u.full_name AS actor_name, u.username AS actor_username
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.actor_id
             {$whereSql}
             ORDER BY a.created_at DESC
             LIMIT 50 OFFSET {$offset}",
            $params
        );

        $users = Database::select("SELECT id, username, full_name FROM users ORDER BY username");

        view_layout('app', 'admin.audit', [
            'logs'    => $logs,
            'users'   => $users,
            'total'   => $total,
            'page'    => $page,
            'filters' => [
                'action'   => $action,
                'actor_id' => $actor,
                'from'     => $from,
                'to'       => $to,
            ],
            'title'   => 'رویدادنگاری',
        ]);
    }
}