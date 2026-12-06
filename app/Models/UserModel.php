<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class UserModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT u.id, u.role_id, u.name, u.email, u.password_hash, u.is_active, r.name AS role_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.email = :email
             LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        return $user === false ? null : $user;
    }

    public function findById(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT u.id, u.role_id, u.name, u.email, u.password_hash, u.is_active,
                    u.created_at, u.updated_at, r.name AS role_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();

        return $user === false ? null : $user;
    }

    public function findByIdForUpdate(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT u.id, u.role_id, u.name, u.email, u.password_hash, u.is_active,
                    u.created_at, u.updated_at, r.name AS role_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.id = :id
             LIMIT 1
             FOR UPDATE'
        );
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();

        return $user === false ? null : $user;
    }

    public function findRoleById(int $id): ?array
    {
        $statement = $this->pdo->prepare('SELECT id, name FROM roles WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $role = $statement->fetch();

        return $role === false ? null : $role;
    }

    public function roles(): array
    {
        return $this->pdo->query(
            "SELECT id, name FROM roles
             ORDER BY CASE name
                WHEN 'Staff' THEN 1
                WHEN 'Manager' THEN 2
                WHEN 'Administrator' THEN 3
                ELSE 4
             END"
        )->fetchAll();
    }

    public function search(string $search = ''): array
    {
        $sql = 'SELECT u.id, u.name, u.email, u.is_active, u.created_at, r.name AS role_name
                FROM users u
                INNER JOIN roles r ON r.id = u.role_id';
        $parameters = [];
        if ($search !== '') {
            $sql .= ' WHERE u.name LIKE :name_search OR u.email LIKE :email_search';
            $term = '%' . $search . '%';
            $parameters = ['name_search' => $term, 'email_search' => $term];
        }
        $sql .= ' ORDER BY u.name, u.id';

        $statement = $this->pdo->prepare($sql);
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    public function create(string $name, string $email, string $passwordHash, int $roleId): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO users (role_id, name, email, password_hash, is_active)
             VALUES (:role_id, :name, :email, :password_hash, 1)'
        );
        $statement->execute([
            'role_id' => $roleId,
            'name' => $name,
            'email' => $email,
            'password_hash' => $passwordHash,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function updateProfile(int $id, string $name, string $email, int $roleId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE users
             SET name = :name, email = :email, role_id = :role_id
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'name' => $name,
            'email' => $email,
            'role_id' => $roleId,
        ]);
    }

    public function setActive(int $id, bool $isActive): void
    {
        $statement = $this->pdo->prepare('UPDATE users SET is_active = :is_active WHERE id = :id');
        $statement->execute(['id' => $id, 'is_active' => $isActive ? 1 : 0]);
    }

    public function resetPassword(int $id, string $passwordHash): void
    {
        $statement = $this->pdo->prepare('UPDATE users SET password_hash = :password_hash WHERE id = :id');
        $statement->execute(['id' => $id, 'password_hash' => $passwordHash]);
    }

    public function updatePasswordHash(int $id, string $passwordHash): void
    {
        $this->resetPassword($id, $passwordHash);
    }

    public function updateLastLogin(int $id): void
    {
        $statement = $this->pdo->prepare('UPDATE users SET last_login_at = CURRENT_TIMESTAMP(6) WHERE id = :id');
        $statement->execute(['id' => $id]);
    }

    public function activeAdministratorIds(): array
    {
        $statement = $this->pdo->query(
            "SELECT u.id
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE r.name = 'Administrator' AND u.is_active = 1
             FOR UPDATE"
        );

        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    public function hasHistoricalRecords(int $id): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT
                EXISTS(SELECT 1 FROM stock_transactions WHERE performed_by_user_id = :stock_user) OR
                EXISTS(SELECT 1 FROM adjustment_requests WHERE requested_by_user_id = :request_user) OR
                EXISTS(SELECT 1 FROM adjustment_requests WHERE reviewed_by_user_id = :review_user) OR
                EXISTS(SELECT 1 FROM audit_logs WHERE user_id = :audit_user) OR
                EXISTS(SELECT 1 FROM settings WHERE updated_by_user_id = :settings_user)'
        );
        $statement->execute([
            'stock_user' => $id,
            'request_user' => $id,
            'review_user' => $id,
            'audit_user' => $id,
            'settings_user' => $id,
        ]);

        return (bool) $statement->fetchColumn();
    }
}
