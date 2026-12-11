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

	public function auditLogs(): void
	{
		$user = $this->requireRole(['administrateur', 'administrator']);
		if ($user === null) {
			return;
		}

		$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
		$page = $page === false ? 1 : max(1, (int) $page);
		$filters = [
			'action' => $this->queryString('action'),
			'user' => $this->queryString('user'),
			'date_from' => $this->queryString('date_from'),
			'date_to' => $this->queryString('date_to'),
		];
		$logs = \AuditLogModel::search($filters, $page, 20);
		$this->app->render('admin/audit', [
			'user' => $user,
			'csrfToken' => $this->csrfToken(),
			'logs' => $logs,
			'filters' => $filters,
			'actions' => \AuditLogModel::ACTIONS,
			'flash' => $this->takeFlash(),
			'pageTitle' => 'Journal des actions',
		]);
	}

	public function users(): void
	{
		$user = $this->requireRole(['administrateur', 'administrator']);
		if ($user === null) {
			return;
		}
		$this->app->render('admin/users', [
			'user' => $user,
			'csrfToken' => $this->csrfToken(),
			'users' => $this->auth->listUsers(),
			'flash' => $this->takeFlash(),
			'pageTitle' => 'Utilisateurs',
		]);
	}

	public function changeUserRole($id): void
	{
		$user = $this->requireRole(['administrateur', 'administrator']);
		if ($user === null) {
			return;
		}
		$submitted = (string) ($_POST['_csrf'] ?? '');
		$stored = (string) ($_SESSION['_csrf'] ?? '');
		if ($stored === '' || $submitted === '' || !hash_equals($stored, $submitted)) {
			$_SESSION['_flash'] = ['message' => 'La session a expiré. Veuillez réessayer.', 'type' => 'error'];
			$this->app->redirect('/admin/utilisateurs');
			return;
		}
		$targetId = (int) $id;
		$newRole = (string) ($_POST['role'] ?? '');
		$target = $this->auth->findUserById($targetId);
		if ($target === null) {
			$_SESSION['_flash'] = ['message' => 'Utilisateur introuvable.', 'type' => 'error'];
			$this->app->redirect('/admin/utilisateurs');
			return;
		}
		if ($targetId === (int) $user['id']) {
			$_SESSION['_flash'] = ['message' => 'Vous ne pouvez pas modifier votre propre rôle.', 'type' => 'error'];
			$this->app->redirect('/admin/utilisateurs');
			return;
		}
		$oldRole = (string) $target['role'];
		if ($oldRole === $newRole) {
			$this->app->redirect('/admin/utilisateurs');
			return;
		}
		if (!$this->auth->updateUserRole($targetId, $newRole)) {
			$_SESSION['_flash'] = ['message' => 'Rôle invalide ou mise à jour impossible.', 'type' => 'error'];
			$this->app->redirect('/admin/utilisateurs');
			return;
		}
		\AuditLogModel::log((int) $user['id'], 'ROLE_CHANGE', 'user', $targetId, [
			'email' => $target['email'] ?? null,
			'from' => $oldRole,
			'to' => $newRole,
		]);
		$_SESSION['_flash'] = ['message' => 'Le rôle a été mis à jour.', 'type' => 'success'];
		$this->app->redirect('/admin/utilisateurs');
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
