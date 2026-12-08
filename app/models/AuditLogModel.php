<?php
/** Journal des actions (table audit_logs). Ne doit jamais faire échouer l'action qu'il trace. */
class AuditLogModel extends Model
{
    public static function log(?int $userId, string $action, ?string $entity = null, ?int $entityId = null, array $details = []): void
    {
        try {
            self::db()->prepare('INSERT INTO audit_logs (user_id, action, entity, entity_id, details, ip) VALUES (?,?,?,?,?,?)')
                ->execute([
                    $userId, $action, $entity, $entityId,
                    $details ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
                    $_SERVER['REMOTE_ADDR'] ?? null,
                ]);
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }
    }
}
