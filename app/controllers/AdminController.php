<?php

namespace app\controllers;

use app\models\AdminDashboardModel;

class AdminController extends RoleController
{
	public function dashboard(): void
	{
		$user = $this->requireRole(['administrateur', 'administrator']);
		if ($user === null) {
			return;
		}

		$period = filter_var($_GET['period'] ?? 30, FILTER_VALIDATE_INT);
		$period = \in_array($period, [30, 90, 365], true) ? $period : 30;
		$model = new AdminDashboardModel($this->app->db());

		$this->app->render('admin/dashboard', [
			'user' => $user,
			'csrfToken' => $this->csrfToken(),
			'data' => $model->getDashboardData($period),
			'period' => $period,
			'flash' => $this->takeFlash(),
		]);
	}

	public function adminList(string $type): void
	{
		$user = $this->requireRole(['administrateur', 'administrator']);
		if ($user === null) {
			return;
		}

		$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
		$page = $page === false ? 1 : max(1, (int) $page);
		$filters = [
			'q' => $this->queryString('q'),
			'type' => $this->queryString('type'),
			'category' => $this->queryString('category'),
			'stock' => $this->queryString('stock'),
			'status' => $this->queryString('status'),
			'from' => $this->queryString('from'),
			'to' => $this->queryString('to'),
			'sort' => $this->queryString('sort'),
			'dir' => $this->queryString('dir'),
		];
		$invalidDateFilter = $type === 'commandes'
			&& (($filters['from'] !== '' && !$this->isValidDate($filters['from']))
				|| ($filters['to'] !== '' && !$this->isValidDate($filters['to'])));
		if ($filters['from'] !== '' && !$this->isValidDate($filters['from'])) {
			$filters['from'] = '';
		}
		if ($filters['to'] !== '' && !$this->isValidDate($filters['to'])) {
			$filters['to'] = '';
		}

		$model = new AdminDashboardModel($this->app->db());
		$list = $model->getList($type, $filters, $page);
		$this->app->render('admin/list', [
			'user' => $user,
			'csrfToken' => $this->csrfToken(),
			'list' => $list,
			'flash' => $this->takeFlash(),
			'invalidDateFilter' => $invalidDateFilter,
			'pageTitle' => [
				'clients' => 'Clients',
				'produits' => 'Produits',
				'commandes' => 'Commandes',
			][$type] ?? 'Liste',
		]);
	}

	private function queryString(string $key): string
	{
		$value = $_GET[$key] ?? '';
		return \is_string($value) ? trim($value) : '';
	}

	private function isValidDate(string $value): bool
	{
		if ($value === '') {
			return false;
		}

		$date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
		return $date !== false && $date->format('Y-m-d') === $value;
	}
}
