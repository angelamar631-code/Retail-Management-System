<?php
declare(strict_types=1);

namespace App\Services;

final class RolePolicy
{
    private const ROLE_RANKS = [
        'Staff' => 1,
        'Manager' => 2,
        'Administrator' => 3,
    ];

    public function hasRole(string $actualRole, string $requiredRole): bool
    {
        return hash_equals($requiredRole, $actualRole);
    }

    public function canManageUsers(string $role): bool
    {
        return $this->hasRole($role, 'Administrator');
    }

    public function canManageCatalog(string $role): bool
    {
        return in_array($role, ['Administrator', 'Manager'], true);
    }

    public function mayAssignRole(
        string $actorRole,
        int $actorId,
        int $targetUserId,
        string $requestedRole
    ): bool {
        if (!$this->canManageUsers($actorRole) || !isset(self::ROLE_RANKS[$requestedRole])) {
            return false;
        }

        if (
            $actorId === $targetUserId
            && self::ROLE_RANKS[$requestedRole] > (self::ROLE_RANKS[$actorRole] ?? 0)
        ) {
            return false;
        }

        return true;
    }
}
