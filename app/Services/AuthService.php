<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\UserModel;

final class AuthService
{
    public function __construct(private readonly UserModel $users)
    {
    }

    public function authenticate(string $email, string $password): ?array
    {
        $user = $this->users->findByEmail(strtolower(trim($email)));
        if ($user === null || (int) $user['is_active'] !== 1) {
            return null;
        }

        if (!password_verify($password, $user['password_hash'])) {
            return null;
        }

        return $user;
    }

    public function beginSession(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION = [];
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['last_activity'] = time();
        $_SESSION['auth_user'] = [
            'name' => $user['name'],
            'role' => $user['role_name'],
        ];
    }

    public function clearSession(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
}
