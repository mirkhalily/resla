<?php
namespace App;

class AuditLog
{
    public static function record(
        string $action,
        ?string $entityType = null,
        ?int $entityId = null,
        ?array $before = null,
        ?array $after = null,
        string $result = 'success',
        ?string $message = null,
    ): void {
        $user = Auth::user();

        Database::execute(
            "INSERT INTO audit_logs
                (actor_id, actor_ip, user_agent, action, entity_type, entity_id, before, after, result, message, created_at)
             VALUES
                (:actor_id, :ip, :ua, :action, :etype, :eid, :before, :after, :result, :msg, NOW())",
            [
                'actor_id' => $user['id'] ?? null,
                'ip'       => $_SERVER['REMOTE_ADDR'] ?? null,
                'ua'       => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
                'action'   => $action,
                'etype'    => $entityType,
                'eid'      => $entityId,
                'before'   => $before  ? json_encode($before,  JSON_UNESCAPED_UNICODE) : null,
                'after'    => $after   ? json_encode($after,   JSON_UNESCAPED_UNICODE) : null,
                'result'   => $result,
                'msg'      => $message,
            ]
        );
    }
}