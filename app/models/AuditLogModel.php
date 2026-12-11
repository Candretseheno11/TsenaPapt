<?php
/** Journal des actions (table audit_logs). Ne doit jamais faire échouer l'action qu'il trace. */
class AuditLogModel extends Model
{
    public const ACTIONS = [
        'LOGIN' => 'Connexion',
        'LOGIN_FAILED' => 'Connexion échouée',
        'LOGOUT' => 'Déconnexion',
        'CREATE' => 'Création',
        'UPDATE' => 'Modification',
        'DELETE' => 'Suppression logique',
        'PURGE' => 'Suppression définitive',
        'ROLE_CHANGE' => 'Changement de rôle',
        'STATUS_CHANGE' => 'Changement de statut',
    ];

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

    public static function search(array $filters, int $page = 1, int $perPage = 20): array
    {
        $where = ['1 = 1'];
        $args = [];
        $action = trim((string) ($filters['action'] ?? ''));
        $user = trim((string) ($filters['user'] ?? ''));
        $dateFrom = trim((string) ($filters['date_from'] ?? ''));
        $dateTo = trim((string) ($filters['date_to'] ?? ''));

        if ($action !== '' && isset(self::ACTIONS[$action])) {
            $where[] = 'a.action = ?';
            $args[] = $action;
        }
        if ($user !== '') {
            $where[] = "(COALESCE(u.name, '') LIKE ? ESCAPE '\\' OR COALESCE(u.email, '') LIKE ? ESCAPE '\\')";
            $like = self::likePattern($user);
            $args[] = $like;
            $args[] = $like;
        }
        if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $dateFrom)) {
            $where[] = 'date(a.created_at) >= ?';
            $args[] = $dateFrom;
        }
        if (preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $dateTo)) {
            $where[] = 'date(a.created_at) <= ?';
            $args[] = $dateTo;
        }

        return self::paginate(
            'audit_logs a LEFT JOIN users u ON u.id = a.user_id',
            implode(' AND ', $where),
            $args,
            'a.id, a.user_id, a.action, a.entity, a.entity_id, a.details, a.ip, a.created_at, u.name AS user_name, u.email AS user_email',
            'a.created_at DESC, a.id DESC',
            max(1, $page),
            $perPage
        );
    }
}
