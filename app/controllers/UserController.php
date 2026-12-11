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
		if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
			$this->redirectWithMessage('/profile', 'Le nom doit contenir entre 2 et 120 caractères.', 'error');
			return;
		}
		$this->auth->updateUserProfile((int) $user['id'], $name, (string) $user['email']);

		$_SESSION['user']['name'] = $name;
		$this->redirectWithMessage('/profile', 'Votre profil a été mis à jour.', 'success');
	}

	public function requestEmailChange(): void
	{
		$user = $this->currentUser();
		if ($user === null || !$this->hasValidCsrfToken()) {
			$this->redirectWithMessage('/profile', 'La session a expiré. Veuillez réessayer.', 'error'); return;
		}
		$email = strtolower(trim((string) ($_POST['email'] ?? '')));
		if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
			$this->redirectWithMessage('/profile', 'Veuillez saisir une adresse e-mail valide.', 'error'); return;
		}
		if ($email === strtolower((string) $user['email'])) {
			$this->redirectWithMessage('/profile', 'Cette adresse est déjà celle de votre compte.', 'error'); return;
		}
		if ($this->auth->findUserByEmail($email) !== null) {
			$this->redirectWithMessage('/profile', 'Cette adresse est déjà utilisée.', 'error'); return;
		}
		$this->auth->changePendingEmail((int) $user['id'], $email);
		$token = bin2hex(random_bytes(32));
		$this->auth->issueEmailVerification((int) $user['id'], $email, hash('sha256', $token), time() + 86400);
		$url = rtrim((string) $this->app->get('app_url'), '/') . '/verify-email/' . rawurlencode($token);
		$entry = json_encode(['preview_id' => bin2hex(random_bytes(16)), 'date' => gmdate(DATE_ATOM), 'to' => $email, 'subject' => 'Confirmez votre nouvelle adresse e-mail', 'verification_url' => $url, 'body' => "Confirmez votre nouvelle adresse dans les prochaines 24 heures :\\n" . $url], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
		file_put_contents(dirname(__DIR__, 2) . '/mail.log', $entry . PHP_EOL, FILE_APPEND | LOCK_EX);
		$this->redirectWithMessage('/profile', 'Un lien de confirmation a été envoyé à la nouvelle adresse. Votre adresse actuelle reste active jusque-là.', 'success');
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
