<?php

namespace app\controllers;

use app\models\AuthModel;
use flight\Engine;
use PDOException;

class AuthController
{
	private const REMEMBER_COOKIE = 'tsenapapt_remember';
	private const REMEMBER_DURATION = 2592000;
	private const PASSWORD_RESET_DURATION = 3600;
	private const PASSWORD_RESET_REQUEST_LIMIT = 3;
	private const PASSWORD_RESET_REQUEST_WINDOW = 3600;
	private const EMAIL_VERIFICATION_DURATION = 86400;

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

	public function publicRegistration(): void
	{
		if ($this->redirectIfAuthenticated() === true) {
			return;
		}

		$this->render('register', 'Créer un compte', 'Rejoignez TsenaPapt pour accéder à votre espace.');
	}

	public function createPublicAccount(): void
	{
		if (!$this->hasValidCsrfToken()) {
			$this->redirectWithMessage('/register', 'La session a expiré. Veuillez réessayer.', 'error');
			return;
		}

		$name = trim((string) ($_POST['name'] ?? ''));
		$email = strtolower(trim((string) ($_POST['email'] ?? '')));
		$password = (string) ($_POST['password'] ?? '');
		$confirmation = (string) ($_POST['password_confirmation'] ?? '');
		if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
			$this->redirectWithMessage('/register', 'Le nom doit contenir entre 2 et 120 caractères.', 'error');
			return;
		}
		if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
			$this->redirectWithMessage('/register', 'Veuillez saisir une adresse e-mail valide.', 'error');
			return;
		}
		if (strlen($password) < 8 || strlen($password) > 72) {
			$this->redirectWithMessage('/register', 'Le mot de passe doit contenir entre 8 et 72 caractères.', 'error');
			return;
		}
		if ($password !== $confirmation) {
			$this->redirectWithMessage('/register', 'Les deux mots de passe ne correspondent pas.', 'error');
			return;
		}
		if ($this->auth->findUserByEmail($email) !== null) {
			$this->redirectWithMessage('/register', 'Un compte existe déjà avec cette adresse e-mail.', 'error');
			return;
		}

		try {
			$this->auth->createUser($name, $email, password_hash($password, PASSWORD_DEFAULT));
		} catch (PDOException $exception) {
			if ($exception->getCode() !== '23000') {
				throw $exception;
			}
			$this->redirectWithMessage('/register', 'Un compte existe déjà avec cette adresse e-mail.', 'error');
			return;
		}

		$userId = (int) $this->auth->findUserByEmail($email)['id'];
		$this->sendVerificationLink($userId, $email, 'Vérifiez votre adresse e-mail', '/verify-email/');
		$this->redirectWithMessage('/login', 'Un lien de vérification a été envoyé. Vérifiez votre adresse e-mail avant de vous connecter.', 'success');
	}

	public function verifyEmail(string $token): void
	{
		if (!$this->isValidTokenFormat($token) || !$this->auth->verifyEmail(hash('sha256', $token))) {
			$this->redirectWithMessage('/login', 'Ce lien de vérification est invalide ou a expiré.', 'error');
			return;
		}
		$this->redirectWithMessage('/login', 'Votre adresse e-mail est vérifiée. Vous pouvez vous connecter.', 'success');
	}

	public function resendVerification(): void
	{
		if (!$this->hasValidCsrfToken()) {
			$this->redirectWithMessage('/verify-email/resend', 'La session a expiré. Veuillez réessayer.', 'error');
			return;
		}
		$email = strtolower(trim((string) ($_POST['email'] ?? '')));
		$user = filter_var($email, FILTER_VALIDATE_EMAIL) ? $this->auth->findUserByEmail($email) : null;
		if ($user !== null && empty($user['email_verified_at'])) {
			$this->sendVerificationLink((int) $user['id'], $email, 'Vérifiez votre adresse e-mail', '/verify-email/');
		}
		$this->redirectWithMessage('/verify-email/resend', 'Si cette adresse correspond à un compte en attente, un nouveau lien vient d’être envoyé.', 'success');
	}

	public function verificationRequest(): void
	{
		$this->render('resend-verification', 'Renvoyer le lien de vérification', 'Saisissez l’adresse utilisée lors de l’inscription.', [
			'hasVerificationMailPreview' => !empty($_SESSION['email_verification_preview_id']),
		]);
	}

	private function sendVerificationLink(int $userId, string $email, string $subject, string $pathPrefix): void
	{
		$token = bin2hex(random_bytes(32));
		$this->auth->issueEmailVerification($userId, $email, hash('sha256', $token), time() + self::EMAIL_VERIFICATION_DURATION);
		$url = rtrim((string) $this->app->get('app_url'), '/') . $pathPrefix . rawurlencode($token);
		$previewId = bin2hex(random_bytes(16));
		$entry = json_encode(['preview_id' => $previewId, 'date' => gmdate(DATE_ATOM), 'to' => $email, 'subject' => $subject, 'verification_url' => $url, 'body' => "Bonjour,\\n\\nConfirmez votre adresse e-mail en ouvrant ce lien (valable 24 heures) :\\n" . $url], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
		$logPath = dirname(__DIR__, 2) . '/mail.log';
		if ($entry === false || file_put_contents($logPath, $entry . PHP_EOL, FILE_APPEND | LOCK_EX) === false) error_log('Unable to write the verification email to mail.log.');
		else $_SESSION['email_verification_preview_id'] = $previewId;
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
		if (empty($user['email_verified_at'])) {
			$this->redirectWithMessage('/login', 'Votre adresse e-mail n’est pas encore vérifiée. Vous pouvez demander un nouveau lien ci-dessous.', 'error');
			return;
		}

		$this->forgetRememberedSession();
		session_regenerate_id(true);
		$_SESSION['user_id'] = (int) $user['id'];
		if (($_POST['remember'] ?? '') === '1') {
			$this->rememberUser((int) $user['id']);
		}
		$this->setSessionUser($user);
		$this->app->redirect($this->app->roleAccess()->homePath((string) $user['role']));
	}

	public function register(): void
	{
		if (!$this->app->roleAccess()->authorize('users.create')) {
			return;
		}

		$user = $this->currentUser();
		page('users/new', [
			'user' => $user,
			'canChooseRole' => $user !== null && $user['role'] === 'administrateur',
			'customers' => $this->auth->findCustomersWithoutUser(),
			'csrfToken' => $this->csrfToken(),
			'flash' => $this->takeFlash(),
		], 'Créer un compte utilisateur');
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
		$this->render(
			'forgot-password',
			'Mot de passe oublié ?',
			'Nous vous enverrons un lien de réinitialisation.',
			['hasMailPreview' => !empty($_SESSION['password_reset_preview_id'])]
		);
	}

	public function sendPasswordReset(): void
	{
		if (!$this->hasValidCsrfToken()) {
			$this->redirectWithMessage('/forgot-password', 'La session a expiré. Veuillez réessayer.', 'error');
			return;
		}

		unset($_SESSION['password_reset_preview_id']);
		$email = strtolower(trim((string) ($_POST['email'] ?? '')));
		if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
			$withinLimit = $this->auth->recordPasswordResetRequest(
				hash('sha256', $email),
				time(),
				self::PASSWORD_RESET_REQUEST_LIMIT,
				self::PASSWORD_RESET_REQUEST_WINDOW
			);
			$user = $withinLimit ? $this->auth->findUserByEmail($email) : null;
			if ($user !== null) {
				$token = bin2hex(random_bytes(32));
				$previewId = bin2hex(random_bytes(16));
				$this->auth->savePasswordReset(
					(int) $user['id'],
					hash('sha256', $token),
					time() + self::PASSWORD_RESET_DURATION
				);

				$resetUrl = rtrim((string) $this->app->get('app_url'), '/')
					. '/reset-password/' . rawurlencode($token);
				$mailEntry = json_encode([
					'preview_id' => $previewId,
					'date' => gmdate(DATE_ATOM),
					'to' => $email,
					'subject' => 'Réinitialisation du mot de passe',
					'reset_url' => $resetUrl,
					'body' => "Bonjour,\n\nPour choisir un nouveau mot de passe, ouvrez ce lien (valable une heure) :\n"
						. $resetUrl
						. "\n\nSi vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail.",
				], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
				$logPath = dirname(__DIR__, 2) . '/mail.log';
				if ($mailEntry === false || file_put_contents($logPath, $mailEntry . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
					error_log('Unable to write the password reset email to mail.log.');
				} else {
					$_SESSION['password_reset_preview_id'] = $previewId;
				}
			}
		}

		$this->redirectWithMessage(
			'/forgot-password',
			'Si un compte correspond à cette adresse, un lien de réinitialisation vient de lui être envoyé.',
			'success'
		);
	}

	public function mailPreview(): void
	{
		$previewId = (string) ($_SESSION['password_reset_preview_id'] ?? '');
		if (preg_match('/\A[a-f0-9]{32}\z/', $previewId) !== 1) {
			$this->redirectWithMessage('/forgot-password', 'Aucun e-mail de réinitialisation récent n’est disponible.', 'error');
			return;
		}

		$logPath = dirname(__DIR__, 2) . '/mail.log';
		$lines = is_file($logPath) ? file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : false;
		$mail = null;
		if ($lines !== false) {
			foreach (array_reverse($lines) as $line) {
				$entry = json_decode($line, true);
				if (\is_array($entry) && isset($entry['preview_id']) && hash_equals($previewId, (string) $entry['preview_id'])) {
					$mail = $entry;
					break;
				}
			}
		}

		$resetUrl = \is_array($mail) ? (string) ($mail['reset_url'] ?? '') : '';
		$resetPath = parse_url($resetUrl, PHP_URL_PATH);
		if (!\is_array($mail) || filter_var($resetUrl, FILTER_VALIDATE_URL) === false
			|| !\is_string($resetPath) || preg_match('#/reset-password/([a-f0-9]{64})\z#', $resetPath, $matches) !== 1
			|| !$this->auth->hasValidPasswordReset(hash('sha256', $matches[1]))) {
			unset($_SESSION['password_reset_preview_id']);
			$this->redirectWithMessage('/forgot-password', 'Cet e-mail de réinitialisation a expiré ou n’est plus disponible.', 'error');
			return;
		}

		$bodyParts = explode($resetUrl, (string) ($mail['body'] ?? ''), 2);
		$this->render(
			'mail-preview',
			'Votre e-mail de réinitialisation',
			'Envoi simulé : aperçu du dernier message généré pour cette demande.',
			[
				'mailPreview' => [
					'to' => (string) ($mail['to'] ?? ''),
					'subject' => (string) ($mail['subject'] ?? ''),
					'date' => (string) ($mail['date'] ?? ''),
					'resetUrl' => $resetUrl,
					'resetPath' => $resetPath,
					'bodyBefore' => $bodyParts[0] ?? '',
					'bodyAfter' => $bodyParts[1] ?? '',
				],
			]
		);
	}

	public function verificationMailPreview(): void
	{
		$previewId = (string) ($_SESSION['email_verification_preview_id'] ?? '');
		if (preg_match('/\A[a-f0-9]{32}\z/', $previewId) !== 1) {
			$this->redirectWithMessage('/login', 'Aucun e-mail de vérification récent n’est disponible.', 'error'); return;
		}
		$lines = @file(dirname(__DIR__, 2) . '/mail.log', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
		$mail = null;
		foreach (array_reverse($lines) as $line) {
			$entry = json_decode($line, true);
			if (is_array($entry) && hash_equals($previewId, (string) ($entry['preview_id'] ?? ''))) { $mail = $entry; break; }
		}
		$url = (string) ($mail['verification_url'] ?? '');
		$path = parse_url($url, PHP_URL_PATH);
		if (!is_array($mail) || !is_string($path) || preg_match('#/verify-email/([a-f0-9]{64})$#', $path, $m) !== 1 || !$this->auth->hasValidEmailVerification(hash('sha256', $m[1]))) {
			unset($_SESSION['email_verification_preview_id']);
			$this->redirectWithMessage('/login', 'Cet e-mail de vérification a expiré ou n’est plus disponible.', 'error'); return;
		}
		$this->render('mail-preview', 'Votre e-mail de vérification', 'Envoi simulé : aperçu du lien envoyé.', ['mailPreview' => ['to' => (string) $mail['to'], 'subject' => (string) $mail['subject'], 'date' => (string) $mail['date'], 'resetUrl' => $url, 'resetPath' => $path, 'linkLabel' => 'Vérifier mon adresse e-mail', 'bodyBefore' => 'Bonjour, confirmez votre adresse e-mail en cliquant sur le lien ci-dessous.', 'bodyAfter' => 'Ce lien est valable pendant 24 heures.']]);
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

		$this->forgetRememberedSession();
		$_SESSION = [];
		session_regenerate_id(true);
		$this->redirectWithMessage('/login', 'Votre mot de passe a été modifié. Reconnectez-vous avec le nouveau mot de passe.', 'success');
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
		if (empty($user['email_verified_at'])) {
			unset($_SESSION['user'], $_SESSION['user_id']);
			$this->forgetRememberedSession();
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
		if (empty($user['email_verified_at'])) {
			unset($_SESSION['user'], $_SESSION['user_id']);
			$this->forgetRememberedSession();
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
		$this->app->redirect(
			$user === null ? '/login' : $this->app->roleAccess()->homePath($user['role'])
		);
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

}
