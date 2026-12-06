<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class StockTransactionModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function search(array $filters, int $limit, int $offset): array
    {
        [$where, $parameters] = $this->conditions($filters);
        $sql = 'SELECT st.id, st.product_id, st.product_sku_snapshot, st.product_name_snapshot,
                       st.transaction_type, st.quantity_change, st.before_quantity,
                       st.after_quantity, st.notes, st.reference_no, st.unit_cost, st.created_at,
                       u.name AS performed_by_name
                FROM stock_transactions st
                INNER JOIN users u ON u.id = st.performed_by_user_id
                WHERE ' . $where . '
                ORDER BY st.created_at DESC, st.id DESC
                LIMIT :limit OFFSET :offset';
        $statement = $this->pdo->prepare($sql);
        foreach ($parameters as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countSearch(array $filters): int
    {
        [$where, $parameters] = $this->conditions($filters);
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*) FROM stock_transactions st
             INNER JOIN users u ON u.id = st.performed_by_user_id
             WHERE ' . $where
        );
        $statement->execute($parameters);
        return (int) $statement->fetchColumn();
    }

    public function recent(int $limit = 8): array
    {
        $statement = $this->pdo->prepare(
            "SELECT st.id, st.product_name_snapshot, st.product_sku_snapshot,
                    st.transaction_type, st.quantity_change, st.before_quantity,
                    st.after_quantity, st.notes, st.created_at, u.name AS performed_by_name
             FROM stock_transactions st
             INNER JOIN users u ON u.id = st.performed_by_user_id
             WHERE st.transaction_type IN ('stock_in', 'stock_out')
             ORDER BY st.created_at DESC, st.id DESC
             LIMIT :limit"
        );
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    private function conditions(array $filters): array
    {
        $conditions = ["st.transaction_type IN ('stock_in', 'stock_out')"];
        $parameters = [];

        if (in_array($filters['type'] ?? '', ['stock_in', 'stock_out'], true)) {
            $conditions[] = 'st.transaction_type = :type';
            $parameters['type'] = $filters['type'];
        }
        if (($filters['search'] ?? '') !== '') {
            $conditions[] = '(st.product_sku_snapshot LIKE :sku
                OR st.product_name_snapshot LIKE :product_name
                OR st.notes LIKE :notes
                OR st.reference_no LIKE :reference_no
                OR u.name LIKE :user_name)';
            $term = '%' . $filters['search'] . '%';
            $parameters['sku'] = $term;
            $parameters['product_name'] = $term;
            $parameters['notes'] = $term;
            $parameters['reference_no'] = $term;
            $parameters['user_name'] = $term;
        }
        if (($filters['from'] ?? '') !== '') {
            $conditions[] = 'st.created_at >= :date_from';
            $parameters['date_from'] = $filters['from'] . ' 00:00:00';
        }
        if (($filters['to_exclusive'] ?? '') !== '') {
            $conditions[] = 'st.created_at < :date_to';
            $parameters['date_to'] = $filters['to_exclusive'] . ' 00:00:00';
        }

        return [implode(' AND ', $conditions), $parameters];
    }
}
