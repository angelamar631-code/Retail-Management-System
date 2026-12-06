<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class CategoryModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function search(string $search, int $limit, int $offset): array
    {
        $statement = $this->pdo->prepare(
            'SELECT c.id, c.name, c.description, c.is_active, c.created_at,
                    COUNT(p.id) AS product_count
             FROM categories c
             LEFT JOIN products p ON p.category_id = c.id
             WHERE c.name LIKE :name_search
             GROUP BY c.id, c.name, c.description, c.is_active, c.created_at
             ORDER BY c.name, c.id
             LIMIT :limit OFFSET :offset'
        );
        $statement->bindValue('name_search', '%' . $search . '%');
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll();
    }

    public function countSearch(string $search): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM categories WHERE name LIKE :name_search');
        $statement->execute(['name_search' => '%' . $search . '%']);
        return (int) $statement->fetchColumn();
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name, description, is_active, created_at, updated_at
             FROM categories WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $category = $statement->fetch();

        return $category === false ? null : $category;
    }

    public function activeOptions(?int $includeId = null): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name, is_active FROM categories
             WHERE is_active = 1 OR id = :include_id
             ORDER BY name'
        );
        $statement->execute(['include_id' => $includeId]);
        return $statement->fetchAll();
    }

    public function isActive(int $id): bool
    {
        $statement = $this->pdo->prepare('SELECT is_active FROM categories WHERE id = :id');
        $statement->execute(['id' => $id]);
        return (int) $statement->fetchColumn() === 1;
    }

    public function create(string $name, ?string $description): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO categories (name, description) VALUES (:name, :description)'
        );
        $statement->execute(['name' => $name, 'description' => $description]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $name, ?string $description): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE categories SET name = :name, description = :description WHERE id = :id'
        );
        $statement->execute(['id' => $id, 'name' => $name, 'description' => $description]);
    }

    public function setActive(int $id, bool $isActive): void
    {
        $statement = $this->pdo->prepare('UPDATE categories SET is_active = :is_active WHERE id = :id');
        $statement->execute(['id' => $id, 'is_active' => $isActive ? 1 : 0]);
    }
}
