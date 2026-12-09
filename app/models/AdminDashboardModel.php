<?php

namespace app\models;

use flight\database\PdoWrapper;
use PDO;

class AdminDashboardModel
{
	protected PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	public function getDashboardData(int $periodDays): array
	{
		$startDate = (new \DateTimeImmutable('today', new \DateTimeZone('UTC')))
			->modify('-' . ($periodDays - 1) . ' days');
		$today = new \DateTimeImmutable('today', new \DateTimeZone('UTC'));
		$start = $startDate->format('Y-m-d');
		$end = $today->format('Y-m-d');

		$summary = [
			'customers' => (int) $this->db->query(
				'SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL'
			)->fetchColumn(),
			'products' => (int) $this->db->query(
				'SELECT COUNT(*) FROM products WHERE deleted_at IS NULL AND is_active = 1'
			)->fetchColumn(),
			'orders' => (int) $this->db->query(
				'SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL'
			)->fetchColumn(),
			'today_orders' => (int) $this->db->query(
				"SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND order_date = date('now')"
			)->fetchColumn(),
			'pending_orders' => (int) $this->db->query(
				"SELECT COUNT(*) FROM orders WHERE deleted_at IS NULL AND status = 'en_attente'"
			)->fetchColumn(),
		];

		$revenueStatement = $this->db->runQuery(
			"SELECT COALESCE(SUM(total_amount), 0)
			FROM v_orders
			WHERE deleted_at IS NULL
				AND status IN ('payee', 'livree')
				AND order_date BETWEEN ? AND ?",
			[$start, $end]
		);
		$summary['revenue'] = (int) $revenueStatement->fetchColumn();

		$chartStatement = $this->db->runQuery(
			"SELECT order_date, SUM(total_amount) AS revenue
			FROM v_orders
			WHERE deleted_at IS NULL
				AND status IN ('payee', 'livree')
				AND order_date BETWEEN ? AND ?
			GROUP BY order_date
			ORDER BY order_date",
			[$start, $end]
		);

		$bucketCount = 12;
		$buckets = array_fill(0, $bucketCount, 0);
		$bucketWidth = max(1, $periodDays / $bucketCount);
		foreach ($chartStatement->fetchAll(PDO::FETCH_ASSOC) as $row) {
			$date = new \DateTimeImmutable($row['order_date'], new \DateTimeZone('UTC'));
			$offset = (int) $startDate->diff($date)->format('%a');
			$bucketIndex = min($bucketCount - 1, (int) floor($offset / $bucketWidth));
			$buckets[$bucketIndex] += (int) $row['revenue'];
		}

		$maxRevenue = max(1, max($buckets));
		$chartPoints = [];
		$chartLabels = [];
		for ($index = 0; $index < $bucketCount; $index++) {
			$bucketDate = $startDate->modify(
				'+' . (int) round((($periodDays - 1) * $index) / ($bucketCount - 1)) . ' days'
			);
			$chartPoints[] = [
				'x' => 28 + ($index * 64),
				'y' => 166 - (int) round(($buckets[$index] / $maxRevenue) * 132),
				'value' => $buckets[$index],
			];
			if ($index % 2 === 0 || $index === $bucketCount - 1) {
				$chartLabels[] = [
					'x' => 28 + ($index * 64),
					'label' => $bucketDate->format('d/m'),
				];
			}
		}

		$summary['chart'] = [
			'points' => $chartPoints,
			'labels' => $chartLabels,
			'max' => $maxRevenue,
			'start' => $start,
			'end' => $end,
			'period_days' => $periodDays,
		];

		$summary['recent_orders'] = $this->db->runQuery(
			'SELECT id, reference, customer_name, status, order_date, total_amount
			FROM v_orders
			WHERE deleted_at IS NULL
			ORDER BY order_date DESC, id DESC
			LIMIT 5'
		)->fetchAll(PDO::FETCH_ASSOC);

		$summary['low_stock'] = (int) $this->db->query(
			'SELECT COUNT(*) FROM v_low_stock'
		)->fetchColumn();

		return $summary;
	}

	public function getList(string $type, array $filters, int $page, int $perPage = 10): array
	{
		$definitions = [
			'clients' => [
				'from' => 'customers',
				'where' => 'deleted_at IS NULL',
				'columns' => [
					'id' => 'id',
					'name' => 'name',
					'email' => 'email',
					'type' => 'type',
					'created' => 'created_at',
				],
				'default_sort' => 'created',
			],
			'produits' => [
				'from' => 'products p JOIN categories c ON c.id = p.category_id',
				'where' => 'p.deleted_at IS NULL',
				'columns' => [
					'id' => 'p.id',
					'name' => 'p.name',
					'sku' => 'p.sku',
					'category' => 'c.name',
					'price' => 'p.unit_price',
					'stock' => 'p.stock_qty',
				],
				'default_sort' => 'name',
			],
			'commandes' => [
				'from' => 'v_orders',
				'where' => 'deleted_at IS NULL',
				'columns' => [
					'id' => 'id',
					'reference' => 'reference',
					'customer' => 'customer_name',
					'date' => 'order_date',
					'status' => 'status',
					'total' => 'total_amount',
				],
				'default_sort' => 'date',
			],
		];

		if (!isset($definitions[$type])) {
			throw new \InvalidArgumentException('Unknown administrator list type.');
		}

		$definition = $definitions[$type];
		$where = [$definition['where']];
		$params = [];
		$query = trim((string) ($filters['q'] ?? ''));
		if ($query !== '') {
			if ($type === 'clients') {
				$where[] = '(name LIKE ? OR email LIKE ? OR phone LIKE ?)';
				array_push($params, '%' . $query . '%', '%' . $query . '%', '%' . $query . '%');
			} elseif ($type === 'produits') {
				$where[] = '(p.name LIKE ? OR p.sku LIKE ? OR c.name LIKE ?)';
				array_push($params, '%' . $query . '%', '%' . $query . '%', '%' . $query . '%');
			} else {
				$where[] = '(reference LIKE ? OR customer_name LIKE ? OR user_name LIKE ?)';
				array_push($params, '%' . $query . '%', '%' . $query . '%', '%' . $query . '%');
			}
		}

		if ($type === 'clients' && \in_array($filters['type'] ?? '', [
			'particulier', 'ecole', 'entreprise', 'association',
		], true)) {
			$where[] = 'type = ?';
			$params[] = $filters['type'];
		}

		if ($type === 'produits') {
			$categoryId = filter_var($filters['category'] ?? null, FILTER_VALIDATE_INT);
			if ($categoryId !== false && $categoryId !== null && $categoryId > 0) {
				$where[] = 'p.category_id = ?';
				$params[] = $categoryId;
			}

			if (($filters['stock'] ?? '') === 'low') {
				$where[] = 'p.is_active = 1 AND p.stock_qty <= p.min_stock';
			} elseif (($filters['stock'] ?? '') === 'out') {
				$where[] = 'p.is_active = 1 AND p.stock_qty = 0';
			} elseif (($filters['stock'] ?? '') === 'inactive') {
				$where[] = 'p.is_active = 0';
			}
		}

		if ($type === 'commandes') {
			if (\in_array($filters['status'] ?? '', [
				'en_attente', 'payee', 'livree', 'annulee',
			], true)) {
				$where[] = 'status = ?';
				$params[] = $filters['status'];
			}
			if ($this->isValidDate($filters['from'] ?? '')) {
				$where[] = 'order_date >= ?';
				$params[] = $filters['from'];
			}
			if ($this->isValidDate($filters['to'] ?? '')) {
				$where[] = 'order_date <= ?';
				$params[] = $filters['to'];
			}
		}

		$sortKey = (string) ($filters['sort'] ?? $definition['default_sort']);
		$sortColumn = $definition['columns'][$sortKey] ?? $definition['columns'][$definition['default_sort']];
		$direction = strtolower((string) ($filters['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
		$whereSql = implode(' AND ', $where);

		$countStatement = $this->db->runQuery(
			'SELECT COUNT(*) FROM ' . $definition['from'] . ' WHERE ' . $whereSql,
			$params
		);
		$total = (int) $countStatement->fetchColumn();
		$totalPages = max(1, (int) ceil($total / $perPage));
		$page = min(max(1, $page), $totalPages);
		$offset = ($page - 1) * $perPage;

		$selects = [
			'clients' => 'SELECT id, name, type, email, phone, created_at',
			'produits' => 'SELECT p.id, p.name, p.sku, c.name AS category_name, p.unit_price, p.stock_qty, p.min_stock, p.is_active',
			'commandes' => 'SELECT id, reference, customer_name, user_name, status, order_date, total_amount',
		];
		$orderById = $type === 'produits' ? 'p.id' : 'id';
		$statement = $this->db->runQuery(
			$selects[$type] . ' FROM ' . $definition['from']
				. ' WHERE ' . $whereSql
				. ' ORDER BY ' . $sortColumn . ' ' . $direction . ', ' . $orderById . ' DESC'
				. ' LIMIT ' . $perPage . ' OFFSET ' . $offset,
			$params
		);

		return [
			'type' => $type,
			'rows' => $statement->fetchAll(PDO::FETCH_ASSOC),
			'total' => $total,
			'page' => $page,
			'per_page' => $perPage,
			'total_pages' => $totalPages,
			'filters' => $filters,
			'sort' => $sortKey,
			'direction' => strtolower($direction),
			'categories' => $type === 'produits'
				? $this->db->query('SELECT id, name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_ASSOC)
				: [],
		];
	}

	protected function isValidDate($value): bool
	{
		if (!\is_string($value) || $value === '') {
			return false;
		}

		$date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
		return $date !== false && $date->format('Y-m-d') === $value;
	}
}
