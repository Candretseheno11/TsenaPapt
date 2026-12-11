<?php

namespace app\controllers;

use PDOException;

class UserController extends RoleController
{
	public function dashboard(): void
	{
		$user = $this->requireRole(['utilisateur']);
		if ($user === null) {
			return;
		}

		page('user/dashboard', ['user' => $user], 'Mon espace');
	}

	public function profile(): void
	{
		$user = $this->currentUser();
		if ($user === null) {
			$this->app->redirect('/login');
			return;
		}

		page('users/profile', [
			'user' => $user,
			'csrfToken' => $this->csrfToken(),
			'flash' => $this->takeFlash(),
		], 'Mon profil');
	}

	public function updateProfile(): void
	{
		$user = $this->currentUser();
		if ($user === null) {
			$this->app->redirect('/login');
			return;
		}
		if (!$this->hasValidCsrfToken()) {
			$this->redirectWithMessage('/profile', 'La session a expiré. Veuillez réessayer.', 'error');
			return;
		}

		$name = trim((string) ($_POST['name'] ?? ''));
		$email = strtolower(trim((string) ($_POST['email'] ?? '')));
		if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
			$this->redirectWithMessage('/profile', 'Le nom doit contenir entre 2 et 120 caractères.', 'error');
			return;
		}
		if (mb_strlen($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
			$this->redirectWithMessage('/profile', 'Veuillez saisir une adresse e-mail valide.', 'error');
			return;
		}

		try {
			$this->auth->updateUserProfile((int) $user['id'], $name, $email);
		} catch (PDOException $exception) {
			if ($exception->getCode() !== '23000') {
				throw $exception;
			}
			$this->redirectWithMessage('/profile', 'Un compte existe déjà avec cette adresse e-mail.', 'error');
			return;
		}

		$_SESSION['user']['name'] = $name;
		$_SESSION['user']['email'] = $email;
		\AuditLogModel::log((int) $user['id'], 'UPDATE', 'user', (int) $user['id'], ['action' => 'profile_update']);
		$this->redirectWithMessage('/profile', 'Votre profil a été mis à jour.', 'success');
	}

	public function changePassword(): void
	{
		$user = $this->currentUser();
		if ($user === null) {
			$this->app->redirect('/login');
			return;
		}
		if (!$this->hasValidCsrfToken()) {
			$this->redirectWithMessage('/profile', 'La session a expiré. Veuillez réessayer.', 'error');
			return;
		}

		$currentPassword = (string) ($_POST['current_password'] ?? '');
		$password = (string) ($_POST['password'] ?? '');
		$confirmation = (string) ($_POST['password_confirmation'] ?? '');
		if (\strlen($password) < 8 || \strlen($password) > 72) {
			$this->redirectWithMessage('/profile', 'Le nouveau mot de passe doit contenir entre 8 et 72 caractères.', 'error');
			return;
		}
		if ($password !== $confirmation) {
			$this->redirectWithMessage('/profile', 'Les deux nouveaux mots de passe ne correspondent pas.', 'error');
			return;
		}
		if (!$this->auth->changeUserPassword(
			(int) $user['id'],
			$currentPassword,
			password_hash($password, PASSWORD_DEFAULT)
		)) {
			$this->redirectWithMessage('/profile', 'Le mot de passe actuel est incorrect.', 'error');
			return;
		}

		\AuditLogModel::log((int) $user['id'], 'UPDATE', 'user', (int) $user['id'], ['action' => 'password_change']);
		$this->redirectWithMessage('/profile', 'Votre mot de passe a été modifié.', 'success');
	}

	private function hasValidCsrfToken(): bool
	{
		$submitted = (string) ($_POST['_csrf'] ?? '');
		$stored = (string) ($_SESSION['_csrf'] ?? '');

		return $stored !== '' && $submitted !== '' && hash_equals($stored, $submitted);
	}

	private function redirectWithMessage(string $path, string $message, string $type): void
	{
		$_SESSION['_flash'] = ['message' => $message, 'type' => $type];
		$this->app->redirect($path);
	}
}
