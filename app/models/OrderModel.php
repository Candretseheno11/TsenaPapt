<?php
/** Étape 2 : commandes (lecture, validation d'une saisie, création atomique). */
class OrderModel extends Model
{
    public const STATUSES = [
        'en_attente' => 'En attente',
        'payee'      => 'Payée',
        'livree'     => 'Livrée',
        'annulee'    => 'Annulée',
    ];

    public const SORTS = [
        'date_desc' => 'Plus récente',
        'date_asc'  => 'Plus ancienne',
    ];

    /** Une commande avec client, employé et total (vue v_orders). */
    public static function find(int $id): ?array
    {
        $st = self::db()->prepare('SELECT * FROM v_orders WHERE id = ? AND deleted_at IS NULL');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Lignes + produits en UNE requête (pas de N+1). */
    public static function lines(int $orderId): array
    {
        $st = self::db()->prepare('SELECT p.sku, p.name, l.quantity, l.unit_price, l.quantity * l.unit_price AS line_total
                                   FROM order_lines l JOIN products p ON p.id = l.product_id
                                   WHERE l.order_id = ? ORDER BY l.id');
        $st->execute([$orderId]);
        return $st->fetchAll();
    }

    public static function forCustomer(int $customerId, int $page = 1): array
    {
        return self::paginate(
            'v_orders',
            'customer_id = ? AND deleted_at IS NULL',
            [$customerId],
            'id, reference, status, order_date, total_amount',
            'order_date DESC, id DESC',
            $page,
            5
        );
    }

    public static function forUser(int $userId, array $filters = [], int $page = 1): array
    {
        $options = self::listOptions($filters);
        $where = 'customer_id = (
                 SELECT customer_id FROM users
                 WHERE id = ? AND role = \'utilisateur\' AND is_active = 1
             )
               AND deleted_at IS NULL';
        $args = [$userId];
        if ($options['status'] !== '') {
            $where .= ' AND status = ?';
            $args[] = $options['status'];
        }

        return self::paginate(
            'v_orders',
            $where,
            $args,
            'id, reference, status, order_date, total_amount',
            $options['orderBy'],
            $page,
            5
        );
    }

    public static function findForUser(int $id, int $userId): ?array
    {
        $st = self::db()->prepare(
            'SELECT v.*
             FROM v_orders v
             JOIN users u ON u.customer_id = v.customer_id
             WHERE v.id = ? AND u.id = ? AND u.role = \'utilisateur\'
               AND u.is_active = 1 AND v.deleted_at IS NULL'
        );
        $st->execute([$id, $userId]);
        return $st->fetch() ?: null;
    }

    public static function allForStaff(array $filters = [], int $page = 1): array
    {
        $options = self::listOptions($filters);
        $where = 'deleted_at IS NULL';
        $args = [];
        if ($options['status'] !== '') {
            $where .= ' AND status = ?';
            $args[] = $options['status'];
        }

        return self::paginate(
            'v_orders',
            $where,
            $args,
            'id, reference, status, customer_name, user_name, order_date, total_amount',
            $options['orderBy'],
            $page,
            5
        );
    }

    private static function listOptions(array $filters): array
    {
        $status = $filters['status'] ?? '';
        $sort = $filters['sort'] ?? 'date_desc';
        if (!is_string($status) || ($status !== '' && !array_key_exists($status, self::STATUSES))) {
            throw new \InvalidArgumentException('Invalid order status filter.');
        }
        if (!is_string($sort) || !array_key_exists($sort, self::SORTS)) {
            throw new \InvalidArgumentException('Invalid order date sort.');
        }

        return [
            'status' => $status,
            'orderBy' => $sort === 'date_asc' ? 'order_date ASC, id ASC' : 'order_date DESC, id DESC',
        ];
    }

    public static function approve(int $id): bool
    {
        $st = self::db()->prepare(
            "UPDATE orders SET status = 'payee' WHERE id = ? AND status = 'en_attente' AND deleted_at IS NULL"
        );
        $st->execute([$id]);
        return $st->rowCount() === 1;
    }

    public static function refuse(int $id): bool
    {
        $pdo = self::db();
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $st = $pdo->prepare(
                "UPDATE orders SET status = 'annulee' WHERE id = ? AND status = 'en_attente' AND deleted_at IS NULL"
            );
            $st->execute([$id]);
            if ($st->rowCount() !== 1) {
                $pdo->exec('ROLLBACK');
                return false;
            }

            $pdo->prepare(
                'UPDATE products
                 SET stock_qty = stock_qty + (
                     SELECT COALESCE(SUM(quantity), 0) FROM order_lines
                     WHERE order_id = ? AND product_id = products.id
                 )
                 WHERE id IN (SELECT product_id FROM order_lines WHERE order_id = ?)'
            )->execute([$id, $id]);
            $pdo->exec('COMMIT');
            return true;
        } catch (Throwable $e) {
            try {
                $pdo->exec('ROLLBACK');
            } catch (Throwable $rollbackError) {
                error_log($rollbackError->getMessage());
            }
            throw $e;
        }
    }

    /**
     * Valide la saisie du formulaire de commande.
     * @return array ['data' => valeurs propres, 'old' => saisie à réafficher, 'products' => catalogue utilisé, 'errors' => ...]
     */
    public static function validate(array $in): array
    {
        $customerId = (int) ($in['customer_id'] ?? 0);
        $note       = trim($in['note'] ?? '');
        $errors     = [];
        $lines      = [];          // product_id => quantité (même produit sur 2 lignes : fusionné)
        $oldLines   = [];

        if (!CustomerModel::findActive($customerId)) $errors['customer_id'] = 'Choisissez un client.';

        foreach (($in['product_id'] ?? []) as $i => $pid) {
            $pid = (int) $pid;
            $qty = (int) ($in['quantity'][$i] ?? 0);
            $oldLines[] = ['product_id' => $pid ?: '', 'quantity' => $in['quantity'][$i] ?? ''];
            if ($pid === 0 && $qty === 0) continue;                       // ligne vide ignorée
            if ($pid === 0 || $qty < 1) { $errors['lines'] = "Chaque ligne doit avoir un produit et une quantité d'au moins 1."; continue; }
            $lines[$pid] = ($lines[$pid] ?? 0) + $qty;
        }
        if (!$lines && !isset($errors['lines'])) $errors['lines'] = 'Ajoutez au moins une ligne.';

        $products = [];
        if ($lines && !isset($errors['lines'])) {
            $products = ProductModel::findAvailable(array_keys($lines));
            foreach ($lines as $pid => $qty) {
                if (!isset($products[$pid])) { $errors['lines'] = 'Un produit est introuvable ou indisponible.'; break; }
                if ($qty > $products[$pid]['stock_qty']) {
                    $errors['lines'] = 'Stock insuffisant pour « ' . $products[$pid]['name'] . ' » (disponible : ' . $products[$pid]['stock_qty'] . ').';
                    break;
                }
            }
        }

        return [
            'data'     => ['customer_id' => $customerId, 'note' => $note !== '' ? $note : null, 'lines' => $lines],
            'old'      => ['customer_id' => $customerId, 'note' => $note, 'lines' => $oldLines],
            'products' => $products,
            'errors'   => $errors,
        ];
    }

    /**
     * Crée commande + lignes + décrément de stock en une transaction (tout ou rien).
     * @return array ['id' => int, 'reference' => string] ; lève une exception si échec (rollback fait).
     */
    public static function create(int $customerId, int $userId, ?string $note, array $lines, array $products): array
    {
        $pdo = self::db();
        try {
            $pdo->exec('BEGIN IMMEDIATE');                                // verrou d'écriture : référence unique garantie
            $year = date('Y');
            $last = $pdo->query("SELECT MAX(CAST(substr(reference, 10) AS INTEGER)) FROM orders WHERE reference LIKE 'CMD-$year-%'")->fetchColumn();
            $ref  = sprintf('CMD-%s-%04d', $year, ((int) $last) + 1);

            $pdo->prepare('INSERT INTO orders (reference, customer_id, user_id, note) VALUES (?,?,?,?)')
                ->execute([$ref, $customerId, $userId, $note]);
            $orderId = (int) $pdo->lastInsertId();

            $insLine  = $pdo->prepare('INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (?,?,?,?)');
            $decStock = $pdo->prepare('UPDATE products SET stock_qty = stock_qty - ? WHERE id = ?');   // CHECK stock_qty >= 0 en filet
            foreach ($lines as $pid => $qty) {
                $insLine->execute([$orderId, $pid, $qty, $products[$pid]['unit_price']]);              // prix figé
                $decStock->execute([$qty, $pid]);
            }
            $pdo->exec('COMMIT');
            return ['id' => $orderId, 'reference' => $ref];
        } catch (Throwable $e) {
            try { $pdo->exec('ROLLBACK'); } catch (Throwable $ignore) {}
            throw $e;
        }
    }
}
