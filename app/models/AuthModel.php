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
				email VARCHAR(255) PRIMARY KEY COLLATE NOCASE,
				token_hash VARCHAR(64) NOT NULL,
				expires_at INTEGER NOT NULL
			)'
		);
		$this->db->exec('CREATE INDEX IF NOT EXISTS password_resets_token_idx ON password_resets (token_hash)');
		$this->db->exec(
			'CREATE TABLE IF NOT EXISTS remember_tokens (
				selector VARCHAR(32) PRIMARY KEY,
				user_id INTEGER NOT NULL,
				token_hash VARCHAR(64) NOT NULL,
				expires_at INTEGER NOT NULL
			)'
		);
		$this->db->exec('CREATE INDEX IF NOT EXISTS remember_tokens_user_idx ON remember_tokens (user_id)');
	}

	public function findUserByEmail(string $email): ?array
	{
		$statement = $this->db->runQuery(
			'SELECT id, name, email, password_hash, role, customer_id FROM users WHERE email = ? AND is_active = 1',
			[$email]
		);
		$user = $statement->fetch(PDO::FETCH_ASSOC);

		return \is_array($user) ? $user : null;
	}

	public function findUserById(int $id): ?array
	{
		$statement = $this->db->runQuery(
			'SELECT id, name, email, role, customer_id FROM users WHERE id = ? AND is_active = 1',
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
			'INSERT INTO users (name, email, password_hash, role, customer_id, created_at) VALUES (?, ?, ?, ?, ?, ?)',
			[$name, $email, $passwordHash, $role, $customerId, gmdate('Y-m-d H:i:s')]
		);

		return (int) $this->db->lastInsertId();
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
			'SELECT email FROM password_resets WHERE token_hash = ? AND expires_at > ?',
			[$tokenHash, time()]
		);
		$reset = $statement->fetch(PDO::FETCH_ASSOC);

		if (!\is_array($reset)) {
			$this->db->rollBack();
			return false;
		}

		$this->db->runQuery(
			'UPDATE users SET password_hash = ? WHERE email = ?',
			[$passwordHash, $reset['email']]
		);
		$this->db->runQuery(
			'DELETE FROM remember_tokens WHERE user_id = (SELECT id FROM users WHERE email = ?)',
			[$reset['email']]
		);
		$this->db->runQuery('DELETE FROM password_resets WHERE email = ?', [$reset['email']]);
		$this->db->commit();

		return true;
	}

	public function savePasswordReset(string $email, string $tokenHash, int $expiresAt): void
	{
		$this->db->runQuery('DELETE FROM password_resets WHERE email = ?', [$email]);
		$this->db->runQuery(
			'INSERT INTO password_resets (email, token_hash, expires_at) VALUES (?, ?, ?)',
			[$email, $tokenHash, $expiresAt]
		);
	}

	public function hasValidPasswordReset(string $tokenHash): bool
	{
		$statement = $this->db->runQuery(
			'SELECT 1 FROM password_resets WHERE token_hash = ? AND expires_at > ?',
			[$tokenHash, time()]
		);

		return $statement->fetchColumn() !== false;
	}

	public function findUserByPasswordResetHash(string $tokenHash): ?array
	{
		$statement = $this->db->runQuery(
			'SELECT u.id, u.email FROM password_resets pr JOIN users u ON u.email = pr.email WHERE pr.token_hash = ? AND pr.expires_at > ?',
			[$tokenHash, time()]
		);
		$user = $statement->fetch(PDO::FETCH_ASSOC);
		return \is_array($user) ? $user : null;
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

	public function listUsers(): array
	{
		return $this->db->query(
			"SELECT id, name, email, role, is_active, created_at FROM users ORDER BY created_at DESC, id DESC"
		)->fetchAll(PDO::FETCH_ASSOC);
	}

	public function updateUserRole(int $userId, string $role): bool
	{
		$allowed = ['utilisateur', 'gestionnaire', 'administrateur'];
		if (!in_array($role, $allowed, true)) {
			return false;
		}
		$st = $this->db->runQuery('UPDATE users SET role = ?, updated_at = datetime(\'now\') WHERE id = ? AND is_active = 1', [$role, $userId]);
		return $st->rowCount() === 1;
	}
}
