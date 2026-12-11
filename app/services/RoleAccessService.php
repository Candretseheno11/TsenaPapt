<?php

namespace app\services;

use flight\Engine;

class RoleAccessService
{
	private const PERMISSIONS = [
		'utilisateur' => [
			'products.view',
			'orders.create',
			'orders.view',
		],
		'gestionnaire' => [
			'products.view',
			'orders.create',
			'orders.view',
			'products.create',
			'products.delete',
			'orders.approve',
			'orders.delete',
		],
		'administrateur' => ['*'],
	];

	private const HOME_PATHS = [
		'utilisateur' => '/utilisateur',
		'gestionnaire' => '/gestionnaire',
		'administrateur' => '/admin',
		'administrator' => '/admin',
	];

	private Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	public function authorize(string $permission): bool
	{
		$user = $_SESSION['user'] ?? null;
		$userId = \is_array($user) ? filter_var($user['id'] ?? null, FILTER_VALIDATE_INT) : false;
		if ($userId === false || $userId === null) {
			$this->app->redirect('/login');
			return false;
		}

		$statement = $this->app->db()->runQuery(
			'SELECT role FROM users WHERE id = ? AND is_active = 1',
			[(int) $userId]
		);
		$role = $statement->fetchColumn();
		if (!\is_string($role)) {
			unset($_SESSION['user'], $_SESSION['user_id']);
			$this->app->redirect('/login');
			return false;
		}

		$_SESSION['user']['role'] = $role;
		if (!$this->allows($role, $permission)) {
			$this->app->response()->status(403);
			$this->app->response()->write('Accès interdit.');
			return false;
		}

		return true;
	}

	public function allows(string $role, string $permission): bool
	{
		$permissions = self::PERMISSIONS[$role] ?? [];
		return \in_array('*', $permissions, true) || \in_array($permission, $permissions, true);
	}

	public function homePath(string $role): string
	{
		if (!isset(self::HOME_PATHS[$role])) {
			throw new \UnexpectedValueException('Rôle utilisateur inconnu.');
		}

		return self::HOME_PATHS[$role];
	}
}