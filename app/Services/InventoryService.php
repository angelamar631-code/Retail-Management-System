<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\AuditLogModel;
use PDO;
use RuntimeException;

final class InventoryService
{
    private PDO $pdo;
    private AuditLogModel $auditLogs;

    public function __construct(?PDO $pdo = null, ?AuditLogModel $auditLogs = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->auditLogs = $auditLogs ?? new AuditLogModel($this->pdo);
    }

    public function stockIn(
        int $productId,
        int $quantity,
        ?string $unitCost,
        int $userId,
        ?string $notes = null
    ): array
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Quantity received must be greater than zero.');
        }
        if ($unitCost !== null && (!is_numeric($unitCost) || (float) $unitCost < 0)) {
            throw new \InvalidArgumentException('Unit cost must be a nonnegative amount.');
        }

        return $this->recordMovement($productId, $quantity, 'stock_in', $unitCost, $notes, $userId);
    }

    public function stockOut(int $productId, int $quantity, string $reason, int $userId): array
    {
        $reason = trim($reason);
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Quantity released must be greater than zero.');
        }
        if ($reason === '') {
            throw new \InvalidArgumentException('A reason is required for stock out.');
        }

        return $this->recordMovement($productId, -$quantity, 'stock_out', null, $reason, $userId);
    }

    private function recordMovement(
        int $productId,
        int $quantityChange,
        string $type,
        ?string $unitCost,
        ?string $notes,
        int $userId
    ): array {
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $statement = $this->pdo->prepare(
                'SELECT id, sku, name, supplier_id, quantity, is_active
                 FROM products WHERE id = :id FOR UPDATE'
            );
            $statement->execute(['id' => $productId]);
            $product = $statement->fetch();
            if ($product === false) {
                throw new RuntimeException('The selected product was not found.');
            }
            if ((int) $product['is_active'] !== 1) {
                throw new RuntimeException('Stock cannot be changed for an inactive product.');
            }

            $before = (int) $product['quantity'];
            if ($quantityChange > 0 && $quantityChange > PHP_INT_MAX - $before) {
                throw new RuntimeException('The resulting inventory quantity is too large.');
            }
            if ($quantityChange < 0 && $before < -$quantityChange) {
                throw new RuntimeException('There is not enough stock to complete this stock-out.');
            }
            $after = $before + $quantityChange;

            $supplierName = null;
            if ($product['supplier_id'] !== null) {
                $supplierQuery = $this->pdo->prepare('SELECT name FROM suppliers WHERE id = :id');
                $supplierQuery->execute(['id' => $product['supplier_id']]);
                $supplierName = $supplierQuery->fetchColumn();
                if ($supplierName === false) {
                    $supplierName = null;
                }
            }

            $update = $this->pdo->prepare('UPDATE products SET quantity = :quantity WHERE id = :id');
            $update->execute(['quantity' => $after, 'id' => $productId]);

            $insert = $this->pdo->prepare(
                'INSERT INTO stock_transactions
                    (product_id, performed_by_user_id, supplier_id, product_sku_snapshot,
                     product_name_snapshot, supplier_name_snapshot, transaction_type,
                     quantity_change, before_quantity, after_quantity, notes, unit_cost)
                 VALUES
                    (:product_id, :user_id, :supplier_id, :sku, :product_name,
                     :supplier_name, :type, :quantity_change, :before_quantity,
                     :after_quantity, :notes, :unit_cost)'
            );
            $insert->execute([
                'product_id' => $productId,
                'user_id' => $userId,
                'supplier_id' => $product['supplier_id'],
                'sku' => $product['sku'],
                'product_name' => $product['name'],
                'supplier_name' => $supplierName,
                'type' => $type,
                'quantity_change' => $quantityChange,
                'before_quantity' => $before,
                'after_quantity' => $after,
                'notes' => $notes,
                'unit_cost' => $unitCost,
            ]);
            $transactionId = (int) $this->pdo->lastInsertId();

            $this->auditLogs->record(
                $userId,
                $type,
                'stock_transaction',
                $transactionId,
                ['product_id' => $productId, 'quantity' => $before],
                [
                    'product_id' => $productId,
                    'quantity_change' => $quantityChange,
                    'quantity' => $after,
                    'reason' => $notes,
                ]
            );

            if ($ownsTransaction) {
                $this->pdo->commit();
            }

            return [
                'transaction_id' => $transactionId,
                'before_quantity' => $before,
                'after_quantity' => $after,
            ];
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
}
