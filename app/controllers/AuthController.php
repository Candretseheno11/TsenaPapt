<?php

namespace app\controllers;

use app\models\AuthModel;
use app\models\AdminDashboardModel;
use flight\Engine;
use PDOException;

class AuthController
{
	private const REMEMBER_COOKIE = 'tsenapapt_remember';
	private const REMEMBER_DURATION = 2592000;

	protected Engine $app;
	protected AuthModel $auth;

	public function __construct(Engine $app)
	{
		$this->app = $app;
		$this->startSession();
		$this->auth = new AuthModel($app->db());
		$this->restoreRememberedSession();
	}

	public function home(): void
	{
		$user = $this->currentUser();
		$this->app->redirect($user === null ? '/login' : $this->app->roleAccess()->homePath($user['role']));
	}

	public function landing(): void
	{
		$this->app->render('landing');
	}

	public function login(): void
	{
		if ($this->redirectIfAuthenticated() === true) {
			return;
		}

		$this->render('login', 'Bienvenue', 'Connectez-vous pour accéder à votre espace.');
	}

	public function authenticate(): void
	{
		if (!$this->hasValidCsrfToken()) {
			$this->redirectWithMessage('/login', 'La session a expiré. Veuillez réessayer.', 'error');
			return;
		}

		$email = strtolower(trim((string) ($_POST['email'] ?? '')));
		$password = (string) ($_POST['password'] ?? '');
		$user = $this->auth->findUserByEmail($email);

		if ($user === null || !password_verify($password, $user['password_hash'])) {
			$this->redirectWithMessage('/login', 'Adresse e-mail ou mot de passe incorrect.', 'error');
			return;
		}

		$this->forgetRememberedSession();
		session_regenerate_id(true);
		$_SESSION['user_id'] = (int) $user['id'];
		if (($_POST['remember'] ?? '') === '1') {
			$this->rememberUser((int) $user['id']);
		}
		$this->setSessionUser($user);
		$this->app->redirect('/products');
	}

	public function register(): void
	{
		if (!$this->app->roleAccess()->authorize('users.create')) {
			return;
		}

		$user = $this->currentUser();
		$this->render(
			'register',
			'Créer un compte utilisateur',
			'Créez un accès à la papeterie.',
			[
				'user' => $user,
				'canChooseRole' => $user !== null && $user['role'] === 'administrateur',
				'customers' => $this->auth->findCustomersWithoutUser(),
			]
		);
	}

	public function createAccount(): void
	{
		if (!$this->app->roleAccess()->authorize('users.create')) {
			return;
		}
		if (!$this->hasValidCsrfToken()) {
			$this->redirectWithMessage('/users/new', 'La session a expiré. Veuillez réessayer.', 'error');
			return;
		}

		$password = (string) ($_POST['password'] ?? '');
		$confirmation = (string) ($_POST['password_confirmation'] ?? '');
		$actor = $this->currentUser();
		$role = $actor !== null && $actor['role'] === 'administrateur'
			? (string) ($_POST['role'] ?? 'utilisateur')
			: 'utilisateur';
		$customerId = null;
		if ($role === 'utilisateur') {
			$submittedCustomerId = filter_var($_POST['customer_id'] ?? null, FILTER_VALIDATE_INT);
			$customer = $submittedCustomerId === false || $submittedCustomerId === null
				? null
				: $this->auth->findCustomerById((int) $submittedCustomerId);
			if ($customer === null) {
				$this->redirectWithMessage('/users/new', 'Choisissez une fiche client disponible.', 'error');
				return;
			}
			$customerId = (int) $customer['id'];
			$name = trim((string) $customer['name']);
			$email = strtolower(trim((string) ($customer['email'] ?? $_POST['email'] ?? '')));
		} else {
			$name = trim((string) ($_POST['name'] ?? ''));
			$email = strtolower(trim((string) ($_POST['email'] ?? '')));
		}

		if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
			$this->redirectWithMessage('/users/new', 'Le nom doit contenir entre 2 et 120 caractères.', 'error');
			return;
		}
		if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
			$this->redirectWithMessage('/users/new', 'Veuillez saisir une adresse e-mail valide.', 'error');
			return;
		}
		if (\strlen($password) < 8 || \strlen($password) > 72) {
			$this->redirectWithMessage('/users/new', 'Le mot de passe doit contenir entre 8 et 72 caractères.', 'error');
			return;
		}
		if ($password !== $confirmation) {
			$this->redirectWithMessage('/users/new', 'Les deux mots de passe ne correspondent pas.', 'error');
			return;
		}
		if (!\in_array($role, ['utilisateur', 'gestionnaire', 'administrateur'], true)) {
			$this->redirectWithMessage('/users/new', 'Le rôle sélectionné est invalide.', 'error');
			return;
		}
		if ($this->auth->findUserByEmail($email) !== null) {
			$this->redirectWithMessage('/users/new', 'Un compte existe déjà avec cette adresse e-mail.', 'error');
			return;
		}

		try {
			$this->auth->createUser(
				$name,
				$email,
				password_hash($password, PASSWORD_DEFAULT),
				$role,
				$customerId
			);
		} catch (PDOException $exception) {
			if ($exception->getCode() !== '23000') {
				throw $exception;
			}
			$this->redirectWithMessage('/users/new', 'Un compte existe déjà avec cette adresse e-mail.', 'error');
			return;
		}

		$this->redirectWithMessage(
			$this->app->roleAccess()->homePath((string) ($actor['role'] ?? '')),
			'Le compte utilisateur a été créé.',
			'success'
		);
	}

	public function forgotPassword(): void
	{
		$this->render('forgot-password', 'Mot de passe oublié ?', 'Nous vous enverrons un lien de réinitialisation.');
	}

	public function sendPasswordReset(): void
	{
		if (!$this->hasValidCsrfToken()) {
			$this->redirectWithMessage('/forgot-password', 'La session a expiré. Veuillez réessayer.', 'error');
			return;
		}

		$email = strtolower(trim((string) ($_POST['email'] ?? '')));
		if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
			$user = $this->auth->findUserByEmail($email);
			if ($user !== null) {
				$token = bin2hex(random_bytes(32));
				$this->auth->savePasswordReset($email, hash('sha256', $token), time() + 3600);

				$appUrl = rtrim((string) $this->app->get('app_url'), '/');
				$resetUrl = $appUrl . '/reset-password/' . rawurlencode($token);
				$subject = mb_encode_mimeheader('Réinitialisation du mot de passe', 'UTF-8');
				$message = "Bonjour,\n\nPour choisir un nouveau mot de passe, ouvrez ce lien (valable une heure) :\n"
					. $resetUrl
					. "\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail.";
				$headers = "From: " . $this->app->get('mail_from') . "\r\n"
					. "Content-Type: text/plain; charset=UTF-8";

				if (mail($email, $subject, $message, $headers) !== true) {
					error_log('Unable to send a password reset email.');
				}
			}
		}

		$this->redirectWithMessage(
			'/forgot-password',
			'Si un compte correspond à cette adresse, un lien de réinitialisation vient de lui être envoyé.',
			'success'
		);
	}

	public function resetPassword(string $token): void
	{
		$tokenHash = hash('sha256', $token);
		if (!$this->isValidTokenFormat($token) || !$this->auth->hasValidPasswordReset($tokenHash)) {
			$this->redirectWithMessage('/forgot-password', 'Ce lien est invalide ou a expiré.', 'error');
			return;
		}

		$this->render(
			'reset-password',
			'Nouveau mot de passe',
			'Choisissez un nouveau mot de passe sécurisé.',
			['resetToken' => $token]
		);
	}

	public function updatePassword(string $token): void
	{
		if (!$this->hasValidCsrfToken()) {
			$this->redirectWithMessage('/forgot-password', 'La session a expiré. Veuillez réessayer.', 'error');
			return;
		}

		$password = (string) ($_POST['password'] ?? '');
		$confirmation = (string) ($_POST['password_confirmation'] ?? '');
		if (\strlen($password) < 8 || \strlen($password) > 72) {
			$this->redirectWithMessage('/reset-password/' . rawurlencode($token), 'Le mot de passe doit contenir entre 8 et 72 caractères.', 'error');
			return;
		}
		if ($password !== $confirmation) {
			$this->redirectWithMessage('/reset-password/' . rawurlencode($token), 'Les deux mots de passe ne correspondent pas.', 'error');
			return;
		}

		$updated = $this->isValidTokenFormat($token)
			&& $this->auth->updatePassword(hash('sha256', $token), password_hash($password, PASSWORD_DEFAULT));
		if (!$updated) {
			$this->redirectWithMessage('/forgot-password', 'Ce lien est invalide ou a expiré.', 'error');
			return;
		}

		$this->redirectWithMessage('/login', 'Votre mot de passe a été modifié. Vous pouvez vous connecter.', 'success');
	}

	public function dashboard(): void
	{
		$user = $this->currentUser();
		if ($user === null) {
			$this->app->redirect('/login');
			return;
		}

		if ($user['role'] === 'administrateur' || $user['role'] === 'administrator') {
			$this->app->redirect('/admin');
			return;
		}

		$this->render(
			'dashboard',
			'Votre espace',
			'Vous êtes connecté à votre compte.',
			['user' => $user]
		);
	}

	public function adminDashboard(): void
	{
		$user = $this->requireAdministrator();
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
		$user = $this->requireAdministrator();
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

	public function logout(): void
	{
		if (!$this->hasValidCsrfToken()) {
			$this->redirectWithMessage('/dashboard', 'La session a expiré. Veuillez réessayer.', 'error');
			return;
		}

		$this->forgetRememberedSession();
		$_SESSION = [];
		if (ini_get('session.use_cookies') === '1') {
			$params = session_get_cookie_params();
			setcookie(session_name(), '', [
				'expires' => time() - 42000,
				'path' => $params['path'],
				'domain' => $params['domain'],
				'secure' => $params['secure'],
				'httponly' => $params['httponly'],
				'samesite' => $params['samesite'] ?? 'Lax',
			]);
		}
		session_destroy();
		$this->app->redirect('/login');
	}

	protected function startSession(): void
	{
		if (session_status() === PHP_SESSION_ACTIVE) {
			return;
		}

		$isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
		session_set_cookie_params([
			'lifetime' => 0,
			'path' => '/',
			'secure' => $isHttps,
			'httponly' => true,
			'samesite' => 'Lax',
		]);
		session_start();
	}

	protected function restoreRememberedSession(): void
	{
		if (!empty($_SESSION['user_id']) || empty($_COOKIE[self::REMEMBER_COOKIE])) {
			return;
		}

		$cookie = (string) $_COOKIE[self::REMEMBER_COOKIE];
		if (preg_match('/\A([a-f0-9]{32}):([a-f0-9]{64})\z/', $cookie, $matches) !== 1) {
			$this->clearRememberCookie();
			return;
		}

		$selector = $matches[1];
		$token = $this->auth->findRememberToken($selector);
		if ($token === null || !hash_equals($token['token_hash'], hash('sha256', $matches[2]))) {
			$this->auth->deleteRememberToken($selector);
			$this->clearRememberCookie();
			return;
		}

		$user = $this->auth->findUserById((int) $token['user_id']);
		if ($user === null) {
			$this->auth->deleteRememberToken($selector);
			$this->clearRememberCookie();
			return;
		}

		session_regenerate_id(true);
		$this->setSessionUser($user);
		$this->auth->deleteRememberToken($selector);
		$this->rememberUser((int) $user['id']);
	}

	protected function rememberUser(int $userId): void
	{
		$selector = bin2hex(random_bytes(16));
		$validator = bin2hex(random_bytes(32));
		$expiresAt = time() + self::REMEMBER_DURATION;
		$this->auth->saveRememberToken($userId, $selector, hash('sha256', $validator), $expiresAt);

		if (setcookie(self::REMEMBER_COOKIE, $selector . ':' . $validator, [
			'expires' => $expiresAt,
			'path' => '/',
			'secure' => $this->isHttps(),
			'httponly' => true,
			'samesite' => 'Lax',
		]) === false) {
			$this->auth->deleteRememberToken($selector);
			throw new \RuntimeException('Unable to set the persistent login cookie.');
		}

		$_SESSION['remember_selector'] = $selector;
	}

	protected function forgetRememberedSession(): void
	{
		$selector = (string) ($_SESSION['remember_selector'] ?? '');
		if ($selector === '' && isset($_COOKIE[self::REMEMBER_COOKIE])) {
			$cookie = (string) $_COOKIE[self::REMEMBER_COOKIE];
			if (preg_match('/\A([a-f0-9]{32}):[a-f0-9]{64}\z/', $cookie, $matches) === 1) {
				$selector = $matches[1];
			}
		}

		if ($selector !== '') {
			$this->auth->deleteRememberToken($selector);
		}
		$this->clearRememberCookie();
		unset($_SESSION['remember_selector']);
	}

	protected function clearRememberCookie(): void
	{
		if (setcookie(self::REMEMBER_COOKIE, '', [
			'expires' => time() - 3600,
			'path' => '/',
			'secure' => $this->isHttps(),
			'httponly' => true,
			'samesite' => 'Lax',
		]) === false) {
			throw new \RuntimeException('Unable to clear the persistent login cookie.');
		}
	}

	protected function isHttps(): bool
	{
		return isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
	}

	protected function isAuthenticated(): bool
	{
		return $this->currentUser() !== null;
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

		$this->setSessionUser($user);
		return $user;
	}

	protected function redirectIfAuthenticated(): bool
	{
		if (!$this->isAuthenticated()) {
			return false;
		}

		$user = $this->currentUser();
		$this->app->redirect($user === null ? '/login' : '/products');
		return true;
	}

	protected function setSessionUser(array $user): void
	{
		$_SESSION['user_id'] = (int) $user['id'];
		$_SESSION['user'] = [
			'id' => (int) $user['id'],
			'name' => (string) $user['name'],
			'email' => (string) $user['email'],
			'role' => (string) $user['role'],
			'customer_id' => isset($user['customer_id']) ? (int) $user['customer_id'] : null,
		];
	}

	protected function hasValidCsrfToken(): bool
	{
		$submitted = (string) ($_POST['_csrf'] ?? '');
		$stored = (string) ($_SESSION['_csrf'] ?? '');

		return $stored !== '' && $submitted !== '' && hash_equals($stored, $submitted);
	}

	protected function csrfToken(): string
	{
		if (empty($_SESSION['_csrf']) === true) {
			$_SESSION['_csrf'] = bin2hex(random_bytes(32));
		}

		return $_SESSION['_csrf'];
	}

	protected function render(string $page, string $title, string $subtitle, array $data = []): void
	{
		$this->app->render('auth', array_merge($data, [
			'page' => $page,
			'title' => $title,
			'subtitle' => $subtitle,
			'csrfToken' => $this->csrfToken(),
			'flash' => $this->takeFlash(),
		]));
	}

	protected function redirectWithMessage(string $path, string $message, string $type): void
	{
		$_SESSION['_flash'] = ['message' => $message, 'type' => $type];
		$this->app->redirect($path);
	}

	protected function takeFlash(): ?array
	{
		$flash = $_SESSION['_flash'] ?? null;
		unset($_SESSION['_flash']);

		return \is_array($flash) ? $flash : null;
	}

	protected function isValidTokenFormat(string $token): bool
	{
		return preg_match('/\A[a-f0-9]{64}\z/', $token) === 1;
	}

	protected function requireAdministrator(): ?array
	{
		$user = $this->currentUser();
		if ($user === null) {
			$this->app->redirect('/login');
			return null;
		}

		if (!\in_array($user['role'], ['administrateur', 'administrator'], true)) {
			$this->app->redirect('/dashboard');
			return null;
		}

		return $user;
	}

	protected function queryString(string $key): string
	{
		$value = $_GET[$key] ?? '';
		return \is_string($value) ? trim($value) : '';
	}

	protected function isValidDate(string $value): bool
	{
		if ($value === '') {
			return false;
		}

		$date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
		return $date !== false && $date->format('Y-m-d') === $value;
	}
}
