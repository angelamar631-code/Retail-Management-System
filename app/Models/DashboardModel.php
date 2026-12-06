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
        return [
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
    }
}
