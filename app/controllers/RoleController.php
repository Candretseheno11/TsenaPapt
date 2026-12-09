<?php

namespace app\controllers;

use app\models\AuthModel;
use flight\Engine;

abstract class RoleController
{
	protected Engine $app;
	protected AuthModel $auth;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->auth = new AuthModel($app->db());
	}

	protected function currentUser(): ?array
	{
		$userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
		if ($userId === false || $userId === null) {
			return null;
		}

		$user = $this->auth->findUserById((int) $userId);
		if ($user === null) {
			unset($_SESSION['user'], $_SESSION['user_id']);
			return null;
		}

		$_SESSION['user'] = [
			'id' => (int) $user['id'],
			'name' => (string) $user['name'],
			'email' => (string) $user['email'],
			'role' => (string) $user['role'],
			'customer_id' => isset($user['customer_id']) ? (int) $user['customer_id'] : null,
		];

		return $_SESSION['user'];
	}

	protected function requireRole(array $roles): ?array
	{
		$user = $this->currentUser();
		if ($user === null) {
			$this->app->redirect('/login');
			return null;
		}

		if (!\in_array($user['role'], $roles, true)) {
			$this->app->redirect($this->app->roleAccess()->homePath($user['role']));
			return null;
		}

		return $user;
	}

	protected function csrfToken(): string
	{
		if (empty($_SESSION['_csrf'])) {
			$_SESSION['_csrf'] = bin2hex(random_bytes(32));
		}

		return $_SESSION['_csrf'];
	}

	protected function takeFlash(): ?array
	{
		$flash = $_SESSION['_flash'] ?? null;
		unset($_SESSION['_flash']);

		return \is_array($flash) ? $flash : null;
	}
}
