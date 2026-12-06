<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class AdjustmentRequestModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function search(string $status, string $search, int $limit, int $offset): array
    {
        [$where, $parameters] = $this->conditions($status, $search);
        $statement = $this->pdo->prepare(
            'SELECT ar.id, ar.product_id, ar.requested_by_user_id, ar.target_quantity, ar.reason,
                    ar.status, ar.reviewed_by_user_id, ar.reviewed_at, ar.review_notes, ar.created_at,
                    p.sku, p.name AS product_name, p.quantity AS current_quantity, p.is_active AS product_active,
                    requester.name AS requester_name, reviewer.name AS reviewer_name
             FROM adjustment_requests ar
             INNER JOIN products p ON p.id = ar.product_id
             INNER JOIN users requester ON requester.id = ar.requested_by_user_id
             LEFT JOIN users reviewer ON reviewer.id = ar.reviewed_by_user_id
             WHERE ' . $where . '
             ORDER BY CASE ar.status WHEN \'pending\' THEN 0 ELSE 1 END, ar.created_at DESC, ar.id DESC
             LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countSearch(string $status, string $search): int
    {
        [$where, $parameters] = $this->conditions($status, $search);
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM adjustment_requests ar
             INNER JOIN products p ON p.id = ar.product_id
             INNER JOIN users requester ON requester.id = ar.requested_by_user_id
             WHERE ' . $where
        );
        $statement->execute($parameters);
        return (int) $statement->fetchColumn();
    }

    public function activeProducts(): array
    {
        return $this->pdo->query(
            'SELECT id, sku, name, unit, quantity
             FROM products WHERE is_active = 1 ORDER BY name'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, product_id, requested_by_user_id, target_quantity, reason, status,
                    reviewed_by_user_id, reviewed_at, review_notes
             FROM adjustment_requests WHERE id = :id LIMIT 1'
        );
        $statement->execute(['id' => $id]);
        $request = $statement->fetch();
        return $request === false ? null : $request;
    }

    private function conditions(string $status, string $search): array
    {
        $conditions = ['1 = 1'];
        $parameters = [];
        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $conditions[] = 'ar.status = :status';
            $parameters['status'] = $status;
        }
        if ($search !== '') {
            $conditions[] = '(p.sku LIKE :sku OR p.name LIKE :product_name
                OR requester.name LIKE :requester_name OR ar.reason LIKE :reason)';
            $term = '%' . $search . '%';
            $parameters['sku'] = $term;
            $parameters['product_name'] = $term;
            $parameters['requester_name'] = $term;
            $parameters['reason'] = $term;
        }
        return [implode(' AND ', $conditions), $parameters];
    }
}
