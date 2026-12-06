<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class SupplierModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function search(string $search, int $limit, int $offset): array
    {
        $statement = $this->pdo->prepare(
            'SELECT s.id, s.name, s.contact_person, s.email, s.phone, s.address,
                    s.is_active, s.created_at, COUNT(p.id) AS product_count
             FROM suppliers s
             LEFT JOIN products p ON p.supplier_id = s.id
             WHERE s.name LIKE :name_search
                OR s.contact_person LIKE :contact_search
                OR s.email LIKE :email_search
                OR s.phone LIKE :phone_search
             GROUP BY s.id, s.name, s.contact_person, s.email, s.phone, s.address,
                      s.is_active, s.created_at
             ORDER BY s.name, s.id
             LIMIT :limit OFFSET :offset'
        );
        $term = '%' . $search . '%';
        $statement->bindValue('name_search', $term);
        $statement->bindValue('contact_search', $term);
        $statement->bindValue('email_search', $term);
        $statement->bindValue('phone_search', $term);
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countSearch(string $search): int
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM suppliers
             WHERE name LIKE :name_search
                OR contact_person LIKE :contact_search
                OR email LIKE :email_search
                OR phone LIKE :phone_search'
        );
        $term = '%' . $search . '%';
        $statement->execute([
            'name_search' => $term,
            'contact_search' => $term,
            'email_search' => $term,
            'phone_search' => $term,
        ]);
        return (int) $statement->fetchColumn();
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name, contact_person, email, phone, address, is_active, created_at, updated_at
             FROM suppliers WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $supplier = $statement->fetch();
        return $supplier === false ? null : $supplier;
    }

    public function activeOptions(?int $includeId = null): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, name, is_active FROM suppliers
             WHERE is_active = 1 OR id = :include_id
             ORDER BY name'
        );
        $statement->execute(['include_id' => $includeId]);
        return $statement->fetchAll();
    }

    public function isActive(int $id): bool
    {
        $statement = $this->pdo->prepare('SELECT is_active FROM suppliers WHERE id = :id');
        $statement->execute(['id' => $id]);
        return (int) $statement->fetchColumn() === 1;
    }

    public function create(array $data): int
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO suppliers (name, contact_person, email, phone, address)
             VALUES (:name, :contact_person, :email, :phone, :address)'
        );
        $statement->execute([
            'name' => $data['name'],
            'contact_person' => $data['contact_person'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'address' => $data['address'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE suppliers
             SET name = :name, contact_person = :contact_person, email = :email,
                 phone = :phone, address = :address
             WHERE id = :id'
        );
        $statement->execute([
            'id' => $id,
            'name' => $data['name'],
            'contact_person' => $data['contact_person'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'address' => $data['address'],
        ]);
    }

    public function setActive(int $id, bool $isActive): void
    {
        $statement = $this->pdo->prepare('UPDATE suppliers SET is_active = :is_active WHERE id = :id');
        $statement->execute(['id' => $id, 'is_active' => $isActive ? 1 : 0]);
    }
}
