<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class DashboardModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function summary(): array
    {
        $summary = [
            'products' => (int) $this->pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn(),
            'categories' => (int) $this->pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
            'suppliers' => (int) $this->pdo->query('SELECT COUNT(*) FROM suppliers')->fetchColumn(),
            'low_stock' => (int) $this->pdo->query(
                'SELECT COUNT(*) FROM products
                 WHERE is_active = 1 AND quantity > 0 AND quantity <= reorder_level'
            )->fetchColumn(),
            'out_of_stock' => (int) $this->pdo->query(
                'SELECT COUNT(*) FROM products WHERE is_active = 1 AND quantity = 0'
            )->fetchColumn(),
        ];

        $summary['in_stock'] = max(0, $summary['products'] - $summary['low_stock'] - $summary['out_of_stock']);
        return $summary;
    }

    public function stockMovementsLastSevenDays(): array
    {
        return $this->pdo->query(
            "SELECT DATE_FORMAT(created_at, '%Y-%m-%d') AS movement_date,
                    SUM(CASE
                        WHEN transaction_type IN ('stock_in', 'adjustment_increase') THEN quantity_change
                        ELSE 0
                    END) AS stock_in,
                    SUM(CASE
                        WHEN transaction_type IN ('stock_out', 'adjustment_decrease') THEN ABS(quantity_change)
                        ELSE 0
                    END) AS stock_out
             FROM stock_transactions
             WHERE created_at >= CURRENT_DATE - INTERVAL 6 DAY
               AND created_at < CURRENT_DATE + INTERVAL 1 DAY
             GROUP BY DATE(created_at)
             ORDER BY DATE(created_at)"
        )->fetchAll();
    }

    public function lowStockProducts(int $limit = 6): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, sku, name, quantity, reorder_level, unit
             FROM products
             WHERE is_active = 1 AND quantity > 0 AND quantity <= reorder_level
             ORDER BY quantity ASC, name ASC
             LIMIT :limit'
        );
        $statement->bindValue('limit', max(1, min(20, $limit)), PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }
}
