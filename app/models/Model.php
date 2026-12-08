<?php
/** Classe de base des modèles : accès PDO + pagination SQL. Tout le SQL de l'application vit dans app/models. */
abstract class Model
{
    protected static function db(): PDO { return Flight::db(); }

    /** Motif LIKE : neutralise % et _ saisis par l'utilisateur (à utiliser avec ESCAPE '\'). */
    public static function likePattern(string $q): string { return '%' . addcslashes($q, '\\%_') . '%'; }

    /**
     * COUNT + page courante en 2 requêtes. $from, $where, $select et $orderBy viennent du CODE
     * (jamais de l'URL brute) ; les valeurs saisies passent par $args (requête préparée).
     */
    protected static function paginate(string $from, string $where, array $args, string $select, string $orderBy, int $page, int $perPage = 10): array
    {
        $st = self::db()->prepare("SELECT COUNT(*) FROM $from WHERE $where");
        $st->execute($args);
        $total = (int) $st->fetchColumn();

        $pages  = max(1, (int) ceil($total / $perPage));
        $page   = min($page, $pages);
        $offset = ($page - 1) * $perPage;

        $st = self::db()->prepare("SELECT $select FROM $from WHERE $where ORDER BY $orderBy LIMIT $perPage OFFSET $offset");
        $st->execute($args);
        return ['rows' => $st->fetchAll(), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }
}
