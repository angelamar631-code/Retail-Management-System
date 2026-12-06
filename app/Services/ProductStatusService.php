<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\AuditLogModel;
use PDO;
use RuntimeException;

final class ProductStatusService
{
    private PDO $pdo;
    private AuditLogModel $auditLogs;

    public function __construct(?PDO $pdo = null, ?AuditLogModel $auditLogs = null)
    {
        $this->pdo = $pdo ?? Database::connection();
        $this->auditLogs = $auditLogs ?? new AuditLogModel($this->pdo);
    }

    public function setActive(int $productId, bool $isActive, int $actorId): void
    {
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $statement = $this->pdo->prepare(
                'SELECT id, sku, name, is_active FROM products WHERE id = :id FOR UPDATE'
            );
            $statement->execute(['id' => $productId]);
            $product = $statement->fetch();
            if ($product === false) {
                throw new RuntimeException('The selected product was not found.');
            }

            $wasActive = (int) $product['is_active'] === 1;
            if ($wasActive === $isActive && $isActive) {
                if ($ownsTransaction) {
                    $this->pdo->commit();
                }
                return;
            }

            $pendingRequests = [];
            if (!$isActive) {
                $pendingQuery = $this->pdo->prepare(
                    "SELECT id, status, requested_by_user_id FROM adjustment_requests
                     WHERE product_id = :product_id AND status = 'pending'
                     FOR UPDATE"
                );
                $pendingQuery->execute(['product_id' => $productId]);
                $pendingRequests = $pendingQuery->fetchAll();
                foreach ($pendingRequests as $request) {
                    if ((int) $request['requested_by_user_id'] === $actorId) {
                        throw new RuntimeException(
                            'You cannot deactivate this product while your adjustment request is pending. Ask another Administrator or Manager to deactivate it.'
                        );
                    }
                }
            }

            if ($wasActive !== $isActive) {
                $update = $this->pdo->prepare('UPDATE products SET is_active = :active WHERE id = :id');
                $update->execute(['active' => $isActive ? 1 : 0, 'id' => $productId]);
            }

            if (!$isActive) {
                $reject = $this->pdo->prepare(
                    "UPDATE adjustment_requests
                     SET status = 'rejected', reviewed_by_user_id = :reviewer_id,
                         reviewed_at = CURRENT_TIMESTAMP(6),
                         review_notes = 'Product deactivated; request rejected.'
                     WHERE id = :id AND status = 'pending'"
                );
                foreach ($pendingRequests as $request) {
                    $reject->execute(['reviewer_id' => $actorId, 'id' => $request['id']]);
                    $this->auditLogs->record(
                        $actorId,
                        'adjustment_rejected',
                        'adjustment_request',
                        (int) $request['id'],
                        ['status' => 'pending'],
                        [
                            'status' => 'rejected',
                            'reason' => 'Product deactivated; request rejected.',
                        ]
                    );
                }
            }

            if ($wasActive !== $isActive) {
                $this->auditLogs->record(
                    $actorId,
                    $isActive ? 'product_activated' : 'product_deactivated',
                    'product',
                    $productId,
                    ['is_active' => $wasActive],
                    ['is_active' => $isActive]
                );
            }

            if ($ownsTransaction) {
                $this->pdo->commit();
            }
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
}
