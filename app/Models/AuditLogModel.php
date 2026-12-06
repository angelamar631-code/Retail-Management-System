<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class AuditLogModel
{
    private PDO $pdo;

    public function __construct(?PDO $pdo = null)
    {
        $this->pdo = $pdo ?? Database::connection();
    }

    public function record(
        ?int $userId,
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $before = null,
        ?array $after = null
    ): void {
        $statement = $this->pdo->prepare(
            'INSERT INTO audit_logs
                (user_id, action, entity_type, entity_id, before_data, after_data,
                 ip_address, user_agent, route, http_method)
             VALUES
                (:user_id, :action, :entity_type, :entity_id, :before_data, :after_data,
                 :ip_address, :user_agent, :route, :http_method)'
        );
        $statement->execute([
            'user_id' => $userId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before_data' => $before === null ? null : json_encode($before, JSON_THROW_ON_ERROR),
            'after_data' => $after === null ? null : json_encode($after, JSON_THROW_ON_ERROR),
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT'])
                ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 255)
                : null,
            'route' => isset($_SERVER['REQUEST_URI']) ? substr((string) $_SERVER['REQUEST_URI'], 0, 255) : null,
            'http_method' => isset($_SERVER['REQUEST_METHOD']) ? substr((string) $_SERVER['REQUEST_METHOD'], 0, 10) : null,
        ]);
    }

    public function search(string $search, int $limit, int $offset): array
    {
        $statement = $this->pdo->prepare(
            'SELECT al.id, al.user_id, al.action, al.entity_type, al.entity_id,
                    al.before_data, al.after_data, al.ip_address, al.user_agent,
                    al.route, al.http_method, al.created_at, u.name AS user_name
             FROM audit_logs al
             LEFT JOIN users u ON u.id = al.user_id
             WHERE al.action LIKE :action_search
                OR al.entity_type LIKE :entity_search
                OR CAST(al.entity_id AS CHAR) LIKE :id_search
                OR u.name LIKE :user_search
             ORDER BY al.created_at DESC, al.id DESC
             LIMIT :limit OFFSET :offset'
        );
        $term = '%' . $search . '%';
        $statement->bindValue('action_search', $term);
        $statement->bindValue('entity_search', $term);
        $statement->bindValue('id_search', $term);
        $statement->bindValue('user_search', $term);
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countSearch(string $search): int
    {
        $statement = $this->pdo->prepare(
            'SELECT COUNT(*)
             FROM audit_logs al
             LEFT JOIN users u ON u.id = al.user_id
             WHERE al.action LIKE :action_search
                OR al.entity_type LIKE :entity_search
                OR CAST(al.entity_id AS CHAR) LIKE :id_search
                OR u.name LIKE :user_search'
        );
        $term = '%' . $search . '%';
        $statement->execute([
            'action_search' => $term,
            'entity_search' => $term,
            'id_search' => $term,
            'user_search' => $term,
        ]);
        return (int) $statement->fetchColumn();
    }
}
