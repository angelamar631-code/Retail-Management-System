<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class SettingsModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function all(): array
    {
        return $this->pdo->query(
            'SELECT s.id, s.setting_key, s.setting_value, s.setting_type,
                    s.updated_by_user_id, s.updated_at, u.name AS updated_by_name
             FROM settings s
             LEFT JOIN users u ON u.id = s.updated_by_user_id
             ORDER BY s.setting_key'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, setting_key, setting_value, setting_type, updated_by_user_id, updated_at
             FROM settings WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $setting = $statement->fetch();
        return $setting === false ? null : $setting;
    }

    public function create(string $key, string $value, string $type, int $userId): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO settings (setting_key, setting_value, setting_type, updated_by_user_id)
             VALUES (:setting_key, :setting_value, :setting_type, :user_id)'
        );
        $statement->execute([
            'setting_key' => $key,
            'setting_value' => $value,
            'setting_type' => $type,
            'user_id' => $userId,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $value, string $type, int $userId): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE settings
             SET setting_value = :setting_value, setting_type = :setting_type, updated_by_user_id = :user_id
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'setting_value' => $value,
            'setting_type' => $type,
            'user_id' => $userId,
        ]);
    }
}
