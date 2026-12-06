<?php
declare(strict_types=1);

namespace App\Core\Middleware;

use App\Core\Flash;
use App\Core\View;
use App\Models\UserModel;
use App\Services\AuthService;
use App\Services\RolePolicy;

final class AuthMiddleware
{
    private ?array $currentUser = null;

    public function __construct(
        private readonly UserModel $users,
        private readonly AuthService $auth,
        private readonly RolePolicy $roles
    ) {
    }

    public function requireAuthenticated(): bool
    {
        $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        if ($userId === false || $userId === null || $userId < 1) {
            $this->redirectToLogin();
            return false;
        }

        $timeout = max(60, (int) \App\Core\Config::env('SESSION_TIMEOUT_SECONDS', '1800'));
        $lastActivity = filter_var($_SESSION['last_activity'] ?? null, FILTER_VALIDATE_INT);
        if ($lastActivity === false || $lastActivity === null || time() - $lastActivity > $timeout) {
            $this->auth->clearSession();
            Flash::add('warning', 'Your session expired. Please sign in again.');
            $this->redirectToLogin();
            return false;
        }

        $user = $this->users->findById($userId);
        if ($user === null || (int) $user['is_active'] !== 1) {
            $this->auth->clearSession();
            Flash::add('danger', 'Your account is unavailable. Please contact an administrator.');
            $this->redirectToLogin();
            return false;
        }

        $this->currentUser = $user;
        $_SESSION['last_activity'] = time();
        $_SESSION['auth_user'] = [
            'name' => $user['name'],
            'role' => $user['role_name'],
        ];

        return true;
    }

    public function requireRole(string $role): bool
    {
        return $this->requireAnyRole([$role]);
    }

    public function requireAnyRole(array $roles): bool
    {
        if (!$this->requireAuthenticated()) {
            return false;
        }

        $authorized = false;
        foreach ($roles as $role) {
            if (is_string($role) && $this->roles->hasRole((string) $this->currentUser['role_name'], $role)) {
                $authorized = true;
                break;
            }
        }
        if (!$authorized) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Access denied'], Flash::consumeAll());
            return false;
        }

        return true;
    }

    public function currentUser(): ?array
    {
        return $this->currentUser;
    }

    private function redirectToLogin(): void
    {
        header('Location: ' . app_url('login'), true, 302);
    }
}
