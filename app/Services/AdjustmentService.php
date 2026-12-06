<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\AuditLogModel;
use PDO;
use RuntimeException;

final class AdjustmentService
{
    private PDO $pdo;
    private AuditLogModel $auditLogs;

    public function __construct(?PDO $pdo = null, ?AuditLogModel $auditLogs = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->auditLogs = $auditLogs ?? new AuditLogModel($this->pdo);
    }

    public function request(int $productId, int $targetQuantity, string $reason, int $requesterId): int
    {
        $reason = trim($reason);
        if ($targetQuantity < 0) {
            throw new \InvalidArgumentException('Target quantity cannot be negative.');
        }
        if ($reason === '' || mb_strlen($reason, 'UTF-8') > 255) {
            throw new \InvalidArgumentException('A reason of up to 255 characters is required.');
        }

        return DatabaseTransaction::run($this->pdo, function () use (
            $productId,
            $targetQuantity,
            $reason,
            $requesterId
        ): int {
            $productQuery = $this->pdo->prepare(
                'SELECT id, sku, name, is_active FROM products WHERE id = :id FOR UPDATE'
            );
            $productQuery->execute(['id' => $productId]);
            $product = $productQuery->fetch();
            if ($product === false) {
                throw new RuntimeException('The selected product was not found.');
            }
            if ((int) $product['is_active'] !== 1) {
                throw new RuntimeException('Adjustment requests can only be made for active products.');
            }

            $insert = $this->pdo->prepare(
                'INSERT INTO adjustment_requests (product_id, requested_by_user_id, target_quantity, reason)
                 VALUES (:product_id, :requester_id, :target_quantity, :reason)'
            );
            $insert->execute([
                'product_id' => $productId,
                'requester_id' => $requesterId,
                'target_quantity' => $targetQuantity,
                'reason' => $reason,
            ]);
            $requestId = (int) $this->pdo->lastInsertId();
            $this->auditLogs->record(
                $requesterId,
                'adjustment_requested',
                'adjustment_request',
                $requestId,
                null,
                [
                    'product_id' => $productId,
                    'target_quantity' => $targetQuantity,
                    'reason' => $reason,
                    'status' => 'pending',
                ]
            );
            return $requestId;
        });
    }

    public function approve(int $requestId, int $reviewerId, ?string $reviewNotes = null): array
    {
        $reviewNotes = $reviewNotes === null ? null : trim($reviewNotes);
        if ($reviewNotes !== null && mb_strlen($reviewNotes, 'UTF-8') > 255) {
            throw new \InvalidArgumentException('Approval notes must be 255 characters or fewer.');
        }

        return DatabaseTransaction::run($this->pdo, function () use ($requestId, $reviewerId, $reviewNotes): array {
            [$product, $request] = $this->lockProductAndRequest($requestId);
            $this->assertPendingAndNotSelf($request, $reviewerId);

            if ((int) $product['is_active'] !== 1) {
                $this->finishReview(
                    $requestId,
                    $reviewerId,
                    'rejected',
                    'Product is inactive; adjustment request rejected.'
                );
                $this->auditLogs->record(
                    $reviewerId,
                    'adjustment_rejected',
                    'adjustment_request',
                    $requestId,
                    ['status' => 'pending', 'target_quantity' => (int) $request['target_quantity']],
                    ['status' => 'rejected', 'reason' => 'Product is inactive.']
                );
                return ['status' => 'rejected', 'changed' => false, 'before' => (int) $product['quantity'], 'after' => (int) $product['quantity']];
            }

            $before = (int) $product['quantity'];
            $after = (int) $request['target_quantity'];
            $change = $after - $before;
            $transactionId = null;
            if ($change !== 0) {
                $updateProduct = $this->pdo->prepare('UPDATE products SET quantity = :quantity WHERE id = :id');
                $updateProduct->execute(['quantity' => $after, 'id' => $product['id']]);
                $transactionId = $this->insertAdjustmentTransaction($product, $requestId, $reviewerId, $before, $change, $after, $reviewNotes);
            }

            $this->finishReview($requestId, $reviewerId, 'approved', $reviewNotes);
            $this->auditLogs->record(
                $reviewerId,
                'adjustment_approved',
                'adjustment_request',
                $requestId,
                ['status' => 'pending', 'target_quantity' => $after, 'product_quantity' => $before],
                [
                    'status' => 'approved',
                    'product_quantity' => $after,
                    'quantity_change' => $change,
                    'stock_transaction_id' => $transactionId,
                    'no_change' => $change === 0,
                ]
            );

            return ['status' => 'approved', 'changed' => $change !== 0, 'before' => $before, 'after' => $after];
        });
    }

    public function reject(int $requestId, int $reviewerId, string $reason): void
    {
        $reason = trim($reason);
        if ($reason === '' || mb_strlen($reason, 'UTF-8') > 255) {
            throw new \InvalidArgumentException('A rejection reason of up to 255 characters is required.');
        }

        DatabaseTransaction::run($this->pdo, function () use ($requestId, $reviewerId, $reason): void {
            [, $request] = $this->lockProductAndRequest($requestId);
            $this->assertPendingAndNotSelf($request, $reviewerId);
            $this->finishReview($requestId, $reviewerId, 'rejected', $reason);
            $this->auditLogs->record(
                $reviewerId,
                'adjustment_rejected',
                'adjustment_request',
                $requestId,
                ['status' => 'pending', 'target_quantity' => (int) $request['target_quantity']],
                ['status' => 'rejected', 'reason' => $reason]
            );
        });
    }

    private function lockProductAndRequest(int $requestId): array
    {
        $productIdQuery = $this->pdo->prepare('SELECT product_id FROM adjustment_requests WHERE id = :id');
        $productIdQuery->execute(['id' => $requestId]);
        $productId = $productIdQuery->fetchColumn();
        if ($productId === false) {
            throw new RuntimeException('The adjustment request was not found.');
        }

        $productQuery = $this->pdo->prepare(
            'SELECT id, sku, name, supplier_id, quantity, is_active
             FROM products WHERE id = :id FOR UPDATE'
        );
        $productQuery->execute(['id' => $productId]);
        $product = $productQuery->fetch();
        if ($product === false) {
            throw new RuntimeException('The adjustment product was not found.');
        }

        $requestQuery = $this->pdo->prepare(
            'SELECT id, product_id, requested_by_user_id, target_quantity, reason, status
             FROM adjustment_requests WHERE id = :id FOR UPDATE'
        );
        $requestQuery->execute(['id' => $requestId]);
        $request = $requestQuery->fetch();
        if ($request === false || (int) $request['product_id'] !== (int) $product['id']) {
            throw new RuntimeException('The adjustment request changed while it was being reviewed. Reload and try again.');
        }
        return [$product, $request];
    }

    private function assertPendingAndNotSelf(array $request, int $reviewerId): void
    {
        if ($request['status'] !== 'pending') {
            throw new RuntimeException('This adjustment request is no longer pending.');
        }
        if ((int) $request['requested_by_user_id'] === $reviewerId) {
            throw new RuntimeException('You cannot review your own adjustment request.');
        }
    }

    private function finishReview(int $requestId, int $reviewerId, string $status, ?string $notes): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE adjustment_requests
             SET status = :status, reviewed_by_user_id = :reviewer_id,
                 reviewed_at = CURRENT_TIMESTAMP(6), review_notes = :review_notes
             WHERE id = :id AND status = \'pending\''
        );
        $statement->execute([
            'status' => $status,
            'reviewer_id' => $reviewerId,
            'review_notes' => $notes,
            'id' => $requestId,
        ]);
        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('This adjustment request was already reviewed. Reload and try again.');
        }
    }

    private function insertAdjustmentTransaction(
        array $product,
        int $requestId,
        int $reviewerId,
        int $before,
        int $change,
        int $after,
        ?string $notes
    ): int {
        $supplierName = null;
        if ($product['supplier_id'] !== null) {
            $supplierQuery = $this->pdo->prepare('SELECT name FROM suppliers WHERE id = :id');
            $supplierQuery->execute(['id' => $product['supplier_id']]);
            $supplierName = $supplierQuery->fetchColumn();
            if ($supplierName === false) {
                $supplierName = null;
            }
        }

        $insert = $this->pdo->prepare(
            'INSERT INTO stock_transactions
                (product_id, performed_by_user_id, supplier_id, adjustment_request_id,
                 product_sku_snapshot, product_name_snapshot, supplier_name_snapshot,
                 transaction_type, quantity_change, before_quantity, after_quantity, notes)
             VALUES
                (:product_id, :reviewer_id, :supplier_id, :request_id, :sku, :product_name,
                 :supplier_name, :transaction_type, :quantity_change, :before_quantity,
                 :after_quantity, :notes)'
        );
        $insert->execute([
            'product_id' => $product['id'],
            'reviewer_id' => $reviewerId,
            'supplier_id' => $product['supplier_id'],
            'request_id' => $requestId,
            'sku' => $product['sku'],
            'product_name' => $product['name'],
            'supplier_name' => $supplierName,
            'transaction_type' => $change > 0 ? 'adjustment_increase' : 'adjustment_decrease',
            'quantity_change' => $change,
            'before_quantity' => $before,
            'after_quantity' => $after,
            'notes' => $notes,
        ]);
        $transactionId = (int) $this->pdo->lastInsertId();
        $this->auditLogs->record(
            $reviewerId,
            'adjustment_stock_transaction',
            'stock_transaction',
            $transactionId,
            ['product_id' => (int) $product['id'], 'quantity' => $before],
            ['product_id' => (int) $product['id'], 'quantity_change' => $change, 'quantity' => $after]
        );
        return $transactionId;
    }
}
