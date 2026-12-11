<?php

namespace app\models;

use flight\database\PdoWrapper;
use PDO;

class AuthModel
{
	protected PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
		$this->createTables();
	}

	protected function createTables(): void
	{
		$this->db->exec(
			'CREATE TABLE IF NOT EXISTS users (
				id INTEGER PRIMARY KEY AUTOINCREMENT,
				name VARCHAR(120) NOT NULL,
				email VARCHAR(255) NOT NULL COLLATE NOCASE UNIQUE,
				password_hash VARCHAR(255) NOT NULL,
				role VARCHAR(32) NOT NULL DEFAULT \'utilisateur\'
					CHECK(role IN (\'utilisateur\', \'gestionnaire\', \'administrateur\')),
				customer_id INTEGER REFERENCES customers(id) ON DELETE SET NULL,
				is_active INTEGER NOT NULL DEFAULT 1,
				created_at DATETIME NOT NULL
			)'
		);
		$userColumns = $this->db->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_ASSOC);
		$hasRole = false;
		foreach ($userColumns as $column) {
			if ($column['name'] === 'role') {
				$hasRole = true;
				break;
			}
		}
		if ($hasRole === false) {
			$this->db->exec(
				"ALTER TABLE users ADD COLUMN role VARCHAR(32) NOT NULL DEFAULT 'utilisateur' "
				. "CHECK(role IN ('utilisateur', 'gestionnaire', 'administrateur'))"
			);
		}
		$hasActive = false;
		foreach ($userColumns as $column) {
			if ($column['name'] === 'is_active') {
				$hasActive = true;
				break;
			}
		}
		if ($hasActive === false) {
			$this->db->exec('ALTER TABLE users ADD COLUMN is_active INTEGER NOT NULL DEFAULT 1');
		}
		$hasCustomer = false;
		foreach ($userColumns as $column) {
			if ($column['name'] === 'customer_id') {
				$hasCustomer = true;
				break;
			}
		}
		if ($hasCustomer === false) {
			$this->db->exec('ALTER TABLE users ADD COLUMN customer_id INTEGER REFERENCES customers(id) ON DELETE SET NULL');
		}
		$this->db->exec(
			'CREATE UNIQUE INDEX IF NOT EXISTS ux_users_customer_account '
			. 'ON users (customer_id) WHERE customer_id IS NOT NULL'
		);

		$this->db->exec(
			'CREATE TABLE IF NOT EXISTS password_resets (
				id INTEGER PRIMARY KEY AUTOINCREMENT,
				user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
				token_hash VARCHAR(64) NOT NULL UNIQUE,
				expires_at TEXT NOT NULL,
				used_at TEXT,
				created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
			)'
		);
		$passwordResetColumns = $this->db->query('PRAGMA table_info(password_resets)')->fetchAll(PDO::FETCH_ASSOC);
		$hasResetUserId = false;
		foreach ($passwordResetColumns as $column) {
			if ($column['name'] === 'user_id') {
				$hasResetUserId = true;
				break;
			}
		}
		if ($hasResetUserId === false) {
			$this->db->exec('ALTER TABLE password_resets RENAME TO password_resets_legacy');
			$this->db->exec(
				'CREATE TABLE password_resets (
					id INTEGER PRIMARY KEY AUTOINCREMENT,
					user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
					token_hash VARCHAR(64) NOT NULL UNIQUE,
					expires_at TEXT NOT NULL,
					used_at TEXT,
					created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
				)'
			);
			$this->db->runQuery(
				'INSERT INTO password_resets (user_id, token_hash, expires_at)
				 SELECT users.id, password_resets_legacy.token_hash,
				        datetime(password_resets_legacy.expires_at, \'unixepoch\')
				 FROM password_resets_legacy
				 JOIN users ON users.email = password_resets_legacy.email'
			);
			$this->db->exec('DROP TABLE password_resets_legacy');
		}
		$this->db->exec('CREATE INDEX IF NOT EXISTS password_resets_token_idx ON password_resets (token_hash)');
		$this->db->exec(
			'CREATE TABLE IF NOT EXISTS password_reset_requests (
				id INTEGER PRIMARY KEY AUTOINCREMENT,
				email_hash VARCHAR(64) NOT NULL,
				requested_at INTEGER NOT NULL
			)'
		);
		$this->db->exec(
			'CREATE INDEX IF NOT EXISTS password_reset_requests_email_time_idx '
			. 'ON password_reset_requests (email_hash, requested_at)'
		);
		$this->db->exec(
			'CREATE TABLE IF NOT EXISTS remember_tokens (
				selector VARCHAR(32) PRIMARY KEY,
				user_id INTEGER NOT NULL,
				token_hash VARCHAR(64) NOT NULL,
				expires_at INTEGER NOT NULL
			)'
		);
		$this->db->exec('CREATE INDEX IF NOT EXISTS remember_tokens_user_idx ON remember_tokens (user_id)');
		$userColumns = $this->db->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_ASSOC);
		$columnNames = array_column($userColumns, 'name');
		if (!in_array('email_verified_at', $columnNames, true)) {
			$this->db->exec('ALTER TABLE users ADD COLUMN email_verified_at TEXT');
			$this->db->exec("UPDATE users SET email_verified_at = created_at WHERE role <> 'utilisateur'");
		}
		if (!in_array('pending_email', $columnNames, true)) {
			$this->db->exec('ALTER TABLE users ADD COLUMN pending_email TEXT');
		}
		$this->db->exec('CREATE TABLE IF NOT EXISTS email_verification_tokens (token_hash TEXT PRIMARY KEY, user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE, email TEXT NOT NULL, expires_at INTEGER NOT NULL, used_at TEXT, created_at TEXT NOT NULL)');
		$this->db->exec('CREATE INDEX IF NOT EXISTS email_verification_user_idx ON email_verification_tokens(user_id)');
	}

	public function findUserByEmail(string $email): ?array
	{
		$statement = $this->db->runQuery(
			'SELECT id, name, email, password_hash, role, customer_id, email_verified_at FROM users WHERE email = ? AND is_active = 1',
			[$email]
		);
		$user = $statement->fetch(PDO::FETCH_ASSOC);

		return \is_array($user) ? $user : null;
	}

	public function findUserById(int $id): ?array
	{
		$statement = $this->db->runQuery(
			'SELECT id, name, email, role, customer_id, email_verified_at, pending_email FROM users WHERE id = ? AND is_active = 1',
			[$id]
		);
		$user = $statement->fetch(PDO::FETCH_ASSOC);

		return \is_array($user) ? $user : null;
	}

	public function createUser(
		string $name,
		string $email,
		string $passwordHash,
		string $role = 'utilisateur',
		?int $customerId = null
	): int
	{
		$this->db->runQuery(
			'INSERT INTO users (name, email, password_hash, role, customer_id, created_at, email_verified_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
			[$name, $email, $passwordHash, $role, $customerId, gmdate('Y-m-d H:i:s'), $role === 'utilisateur' && $customerId === null ? null : gmdate('Y-m-d H:i:s')]
		);

		return (int) $this->db->lastInsertId();
	}

	public function issueEmailVerification(int $userId, string $email, string $tokenHash, int $expiresAt): void
	{
		$this->db->runQuery('UPDATE email_verification_tokens SET used_at = ? WHERE user_id = ? AND used_at IS NULL', [gmdate('Y-m-d H:i:s'), $userId]);
		$this->db->runQuery('INSERT INTO email_verification_tokens (token_hash, user_id, email, expires_at, created_at) VALUES (?, ?, ?, ?, ?)', [$tokenHash, $userId, $email, $expiresAt, gmdate('Y-m-d H:i:s')]);
	}

	public function verifyEmail(string $tokenHash): bool
	{
		$this->db->beginTransaction();
		$row = $this->db->runQuery('SELECT user_id, email FROM email_verification_tokens WHERE token_hash = ? AND expires_at > ? AND used_at IS NULL', [$tokenHash, time()])->fetch(PDO::FETCH_ASSOC);
		if (!is_array($row)) { $this->db->rollBack(); return false; }
		$this->db->runQuery('UPDATE users SET email = ?, pending_email = NULL, email_verified_at = ? WHERE id = ?', [$row['email'], gmdate('Y-m-d H:i:s'), $row['user_id']]);
		$this->db->runQuery('UPDATE email_verification_tokens SET used_at = ? WHERE token_hash = ?', [gmdate('Y-m-d H:i:s'), $tokenHash]);
		$this->db->commit();
		return true;
	}

	public function hasValidEmailVerification(string $tokenHash): bool
	{
		return (bool) $this->db->runQuery('SELECT 1 FROM email_verification_tokens WHERE token_hash = ? AND expires_at > ? AND used_at IS NULL', [$tokenHash, time()])->fetchColumn();
	}

	public function emailVerificationTarget(int $userId): ?string
	{
		$row = $this->db->runQuery('SELECT pending_email, email, email_verified_at FROM users WHERE id = ?', [$userId])->fetch(PDO::FETCH_ASSOC);
		if (!is_array($row) || ($row['email_verified_at'] !== null && $row['pending_email'] === null)) return null;
		return (string) ($row['pending_email'] ?? $row['email']);
	}

	public function changePendingEmail(int $userId, string $email): void
	{
		$this->db->runQuery('UPDATE users SET pending_email = ? WHERE id = ?', [$email, $userId]);
	}

	public function updateUserProfile(int $id, string $name, string $email): void
	{
		$this->db->runQuery(
			'UPDATE users SET name = ?, email = ? WHERE id = ? AND is_active = 1',
			[$name, $email, $id]
		);
	}

	public function changeUserPassword(int $id, string $currentPassword, string $passwordHash): bool
	{
		$this->db->beginTransaction();
		$statement = $this->db->runQuery(
			'SELECT password_hash FROM users WHERE id = ? AND is_active = 1',
			[$id]
		);
		$user = $statement->fetch(PDO::FETCH_ASSOC);
		if (!\is_array($user) || !password_verify($currentPassword, (string) $user['password_hash'])) {
			$this->db->rollBack();
			return false;
		}

		$updated = $this->db->runQuery(
			'UPDATE users SET password_hash = ? WHERE id = ? AND password_hash = ?',
			[$passwordHash, $id, $user['password_hash']]
		);
		if ($updated->rowCount() !== 1) {
			$this->db->rollBack();
			return false;
		}

		$this->db->runQuery('DELETE FROM remember_tokens WHERE user_id = ?', [$id]);
		$this->db->commit();

		return true;
	}

	public function findCustomersWithoutUser(): array
	{
		$statement = $this->db->runQuery(
			'SELECT c.id, c.name, c.email
			 FROM customers c
			 LEFT JOIN users u ON u.customer_id = c.id
			 WHERE c.deleted_at IS NULL AND u.id IS NULL
			 ORDER BY c.name COLLATE NOCASE'
		);

		return $statement->fetchAll(PDO::FETCH_ASSOC);
	}

	public function findCustomerById(int $id): ?array
	{
		$statement = $this->db->runQuery(
			'SELECT c.id, c.name, c.email
			 FROM customers c
			 LEFT JOIN users u ON u.customer_id = c.id
			 WHERE c.id = ? AND c.deleted_at IS NULL AND u.id IS NULL',
			[$id]
		);
		$customer = $statement->fetch(PDO::FETCH_ASSOC);

		return \is_array($customer) ? $customer : null;
	}

	public function updatePassword(string $tokenHash, string $passwordHash): bool
	{
		$this->db->beginTransaction();

		$statement = $this->db->runQuery(
			'SELECT user_id FROM password_resets WHERE token_hash = ? AND expires_at > datetime(\'now\') AND used_at IS NULL',
			[$tokenHash]
		);
		$reset = $statement->fetch(PDO::FETCH_ASSOC);

		if (!\is_array($reset)) {
			$this->db->rollBack();
			return false;
		}

		$userId = (int) $reset['user_id'];
		$claimed = $this->db->runQuery(
			'UPDATE password_resets SET used_at = datetime(\'now\')
			 WHERE token_hash = ? AND expires_at > datetime(\'now\') AND used_at IS NULL',
			[$tokenHash]
		);
		if ($claimed->rowCount() !== 1) {
			$this->db->rollBack();
			return false;
		}

		$updated = $this->db->runQuery(
			'UPDATE users SET password_hash = ? WHERE id = ? AND is_active = 1',
			[$passwordHash, $userId]
		);
		if ($updated->rowCount() !== 1) {
			$this->db->rollBack();
			return false;
		}

		$this->db->runQuery('DELETE FROM remember_tokens WHERE user_id = ?', [$userId]);
		$this->db->runQuery(
			'DELETE FROM password_resets WHERE user_id = ? AND token_hash <> ?',
			[$userId, $tokenHash]
		);
		$this->db->commit();

		return true;
	}

	public function savePasswordReset(int $userId, string $tokenHash, int $expiresAt): void
	{
		$this->db->runQuery('DELETE FROM password_resets WHERE user_id = ?', [$userId]);
		$this->db->runQuery(
			'INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)',
			[$userId, $tokenHash, gmdate('Y-m-d H:i:s', $expiresAt)]
		);
	}

	public function hasValidPasswordReset(string $tokenHash): bool
	{
		$statement = $this->db->runQuery(
			'SELECT 1 FROM password_resets
			 WHERE token_hash = ? AND expires_at > datetime(\'now\') AND used_at IS NULL',
			[$tokenHash]
		);

		return $statement->fetchColumn() !== false;
	}

	public function recordPasswordResetRequest(string $emailHash, int $requestedAt, int $limit, int $window): bool
	{
		$this->db->beginTransaction();
		$this->db->runQuery('DELETE FROM password_reset_requests WHERE requested_at <= ?', [$requestedAt - $window]);
		$statement = $this->db->runQuery(
			'SELECT COUNT(*) FROM password_reset_requests WHERE email_hash = ? AND requested_at > ?',
			[$emailHash, $requestedAt - $window]
		);
		if ((int) $statement->fetchColumn() >= $limit) {
			$this->db->commit();
			return false;
		}

		$this->db->runQuery(
			'INSERT INTO password_reset_requests (email_hash, requested_at) VALUES (?, ?)',
			[$emailHash, $requestedAt]
		);
		$this->db->commit();

		return true;
	}

	public function saveRememberToken(int $userId, string $selector, string $tokenHash, int $expiresAt): void
	{
		$this->db->runQuery('DELETE FROM remember_tokens WHERE expires_at <= ?', [time()]);
		$this->db->runQuery(
			'INSERT INTO remember_tokens (selector, user_id, token_hash, expires_at) VALUES (?, ?, ?, ?)',
			[$selector, $userId, $tokenHash, $expiresAt]
		);
	}

	public function findRememberToken(string $selector): ?array
	{
		$statement = $this->db->runQuery(
			'SELECT user_id, token_hash FROM remember_tokens WHERE selector = ? AND expires_at > ?',
			[$selector, time()]
		);
		$token = $statement->fetch(PDO::FETCH_ASSOC);

		return \is_array($token) ? $token : null;
	}

	public function deleteRememberToken(string $selector): void
	{
		$this->db->runQuery('DELETE FROM remember_tokens WHERE selector = ?', [$selector]);
	}
}
