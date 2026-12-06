<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class ProductModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function search(string $search, int $limit, int $offset): array
    {
        $statement = $this->pdo->prepare(
            'SELECT p.id, p.sku, p.name, p.unit, p.selling_price, p.cost_price, p.quantity,
                    p.reorder_level, p.is_active, c.name AS category_name,
                    s.name AS supplier_name
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             LEFT JOIN suppliers s ON s.id = p.supplier_id
             WHERE p.sku LIKE :sku_search
                OR p.name LIKE :name_search
                OR c.name LIKE :category_search
                OR s.name LIKE :supplier_search
             ORDER BY p.name, p.id
             LIMIT :limit OFFSET :offset'
        );
        $term = '%' . $search . '%';
        $statement->bindValue('sku_search', $term);
        $statement->bindValue('name_search', $term);
        $statement->bindValue('category_search', $term);
        $statement->bindValue('supplier_search', $term);
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countSearch(string $search): int
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             LEFT JOIN suppliers s ON s.id = p.supplier_id
             WHERE p.sku LIKE :sku_search
                OR p.name LIKE :name_search
                OR c.name LIKE :category_search
                OR s.name LIKE :supplier_search'
        );
        $term = '%' . $search . '%';
        $statement->execute([
            'sku_search' => $term,
            'name_search' => $term,
            'category_search' => $term,
            'supplier_search' => $term,
        ]);
        return (int) $statement->fetchColumn();
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT p.id, p.category_id, p.supplier_id, p.sku, p.name, p.description, p.unit,
                    p.cost_price, p.selling_price, p.quantity, p.reorder_level, p.image_path,
                    p.is_active, c.name AS category_name, s.name AS supplier_name
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             LEFT JOIN suppliers s ON s.id = p.supplier_id
             WHERE p.id = :id
             LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $product = $statement->fetch();
        return $product === false ? null : $product;
    }

    public function activeOptions(): array
    {
        return $this->pdo->query(
            'SELECT id, sku, name, quantity, unit
             FROM products WHERE is_active = 1 ORDER BY name'
        )->fetchAll();
    }

    public function create(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO products
                (category_id, supplier_id, sku, name, description, unit, cost_price,
                 selling_price, reorder_level)
             VALUES
                (:category_id, :supplier_id, :sku, :name, :description, :unit, :cost_price,
                 :selling_price, :reorder_level)'
        );
        $statement->execute($data);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $data['id'] = $id;
        $statement = $this->pdo->prepare(
            'UPDATE products
             SET category_id = :category_id, supplier_id = :supplier_id, sku = :sku,
                 name = :name, description = :description, unit = :unit,
                 cost_price = :cost_price, selling_price = :selling_price,
                 reorder_level = :reorder_level
             WHERE id = :id'
        );
        $statement->execute($data);
    }

    public function setActive(int $id, bool $isActive): void
    {
        $statement = $this->pdo->prepare('UPDATE products SET is_active = :is_active WHERE id = :id');
        $statement->execute(['id' => $id, 'is_active' => $isActive ? 1 : 0]);
    }

    public function hasHistoricalRecords(int $id): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT EXISTS(SELECT 1 FROM stock_transactions WHERE product_id = :transaction_product)
                 OR EXISTS(SELECT 1 FROM adjustment_requests WHERE product_id = :adjustment_product)'
        );
        $statement->execute([
            'transaction_product' => $id,
            'adjustment_product' => $id,
        ]);
        return (bool) $statement->fetchColumn();
    }
}
