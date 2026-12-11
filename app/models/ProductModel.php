<?php
/** Étape 2 : produits utilisables dans une commande. */
class ProductModel extends Model
{
    /** Liste des produits actifs, avec filtres de recherche, catégorie et stock bas. */
    public static function search(array $filters, int $page = 1): array
    {
    	$where = ['p.deleted_at IS NULL', 'p.is_active = 1'];
    	$args = [];
    	$query = trim((string) ($filters['q'] ?? ''));
    	if ($query !== '') {
    		$where[] = '(instr(lower(p.name), lower(?)) > 0 OR instr(lower(p.sku), lower(?)) > 0)';
    		$args[] = $query;
    		$args[] = $query;
    	}

    	$categoryId = filter_var($filters['category_id'] ?? null, FILTER_VALIDATE_INT);
    	if ($categoryId !== false && $categoryId !== null && $categoryId > 0) {
    		$where[] = 'p.category_id = ?';
    		$args[] = $categoryId;
    	}
    	if (($filters['stock'] ?? '') === 'low') {
    		$where[] = 'p.stock_qty <= p.min_stock';
    	}

        return self::paginate(
            'products p JOIN categories c ON c.id = p.category_id',
            implode(' AND ', $where),
            $args,
            'p.id, p.sku, p.name, p.unit_price, p.stock_qty, p.min_stock, c.name AS category_name',
            'p.name COLLATE NOCASE',
            $page,
            5
        );
    }

    public static function findActive(int $id): ?array
    {
        $statement = self::db()->prepare(
            'SELECT p.id, p.sku, p.name, p.description, p.unit_price, p.stock_qty, p.min_stock, p.is_active, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.id = ? AND p.deleted_at IS NULL AND p.is_active = 1'
        );
        $statement->execute([$id]);
        return $statement->fetch() ?: null;
    }

    public static function findForAdmin(int $id): ?array
    {
        $statement = self::db()->prepare(
            'SELECT p.id, p.sku, p.name, p.description, p.unit_price, p.stock_qty, p.min_stock, p.is_active, c.name AS category_name
             FROM products p
             JOIN categories c ON c.id = p.category_id
             WHERE p.id = ? AND p.deleted_at IS NULL'
        );
        $statement->execute([$id]);
        return $statement->fetch() ?: null;
    }

    public static function categories(): array
    {
    	return self::db()->query('SELECT id, name FROM categories ORDER BY name COLLATE NOCASE')->fetchAll();
    }

    public static function create(array $data): int
    {
    	$statement = self::db()->prepare(
    		'INSERT INTO products (category_id, sku, name, description, unit_price, stock_qty, min_stock)
    		 VALUES (?, ?, ?, ?, ?, ?, ?)'
    	);
    	$statement->execute([
    		$data['category_id'],
    		$data['sku'],
    		$data['name'],
    		$data['description'],
    		$data['unit_price'],
    		$data['stock_qty'],
    		$data['min_stock'],
    	]);

    	return (int) self::db()->lastInsertId();
    }

    /** Produits actifs, non supprimés (liste déroulante du formulaire). */
    public static function availableForOrder(): array
    {
        return self::db()->query('SELECT id, name, unit_price, stock_qty FROM products
                                  WHERE deleted_at IS NULL AND is_active = 1 ORDER BY name COLLATE NOCASE')->fetchAll();
    }

    /** @return array produits indexés par id (seuls les produits disponibles sont renvoyés) */
    public static function findAvailable(array $ids): array
    {
        if (!$ids) return [];
        $in = implode(',', array_fill(0, count($ids), '?'));
        $st = self::db()->prepare("SELECT id, name, unit_price, stock_qty FROM products
                                   WHERE id IN ($in) AND deleted_at IS NULL AND is_active = 1");
        $st->execute(array_values($ids));
        $out = [];
        foreach ($st->fetchAll() as $p) $out[(int) $p['id']] = $p;
        return $out;
    }

    public static function softDelete(int $id): bool
    {
        $statement = self::db()->prepare(
            "UPDATE products SET deleted_at = datetime('now') WHERE id = ? AND deleted_at IS NULL"
        );
        $statement->execute([$id]);
        return $statement->rowCount() === 1;
    }

    public static function deletePermanently(int $id): bool
    {
        $statement = self::db()->prepare('DELETE FROM products WHERE id = ?');
        $statement->execute([$id]);
        return $statement->rowCount() === 1;
    }
}
