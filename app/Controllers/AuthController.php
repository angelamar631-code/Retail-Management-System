<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Flash;
use App\Core\Middleware\AuthMiddleware;
use App\Models\AuditLogModel;
use App\Models\UserModel;
use App\Services\AuthService;
use App\Services\RolePolicy;
use PDOException;

final class AuthController extends Controller
{
    private UserModel $users;
    private AuthService $auth;
    private AuditLogModel $audit;
    private AuthMiddleware $middleware;

    public function __construct()
    {
        $this->users = new UserModel();
        $this->auth = new AuthService($this->users);
        $this->audit = new AuditLogModel();
        $this->middleware = new AuthMiddleware($this->users, $this->auth, new RolePolicy());
    }

    public function showLogin(): void
    {
        if (!empty($_SESSION['user_id'])) {
            if ($this->middleware->requireAuthenticated()) {
                $this->redirect('dashboard', 302);
            }
            return;
        }

        $this->render('auth/login', [
            'title' => 'Sign in',
            'email' => '',
            'formError' => null,
        ]);
    }

    public function login(): void
    {
        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            $this->render('auth/login', [
                'title' => 'Sign in',
                'email' => '',
                'formError' => 'Your form session expired. Reload the page and try again.',
            ]);
            return;
        }

        $email = isset($_POST['email']) && is_string($_POST['email'])
            ? strtolower(trim($_POST['email']))
            : '';
        $password = isset($_POST['password']) && is_string($_POST['password'])
            ? $_POST['password']
            : '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '' || strlen($password) > 4096) {
            $this->render('auth/login', [
                'title' => 'Sign in',
                'email' => $email,
                'formError' => 'Enter a valid email address and password.',
            ]);
            return;
        }

        $user = $this->auth->authenticate($email, $password);
        if ($user === null) {
            $this->audit->record(null, 'login_failed', 'user', null, null, ['result' => 'failure']);
            $this->render('auth/login', [
                'title' => 'Sign in',
                'email' => $email,
                'formError' => 'The email or password was not recognized, or the account is inactive.',
            ]);
            return;
        }

        $pdo = Database::connection();
        try {
            $pdo->beginTransaction();
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                $this->users->updatePasswordHash(
                    (int) $user['id'],
                    password_hash($password, PASSWORD_DEFAULT)
                );
            }
            $this->users->updateLastLogin((int) $user['id']);
            $this->audit->record(
                (int) $user['id'],
                'login_success',
                'user',
                (int) $user['id'],
                null,
                ['result' => 'success']
            );
            $pdo->commit();
        } catch (\Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        $this->auth->beginSession($user);
        Flash::add('success', 'You are signed in.');
        $this->redirect('dashboard', 303);
    }

    public function logout(): void
    {
        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            $this->render('errors/419', [
                'title' => 'Request expired',
                'message' => 'The sign-out request could not be verified. Reload and try again.',
            ]);
            return;
        }

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId > 0) {
            $this->audit->record($userId, 'logout', 'user', $userId, null, ['result' => 'success']);
        }

        $this->auth->clearSession();
        Csrf::rotate();
        Flash::add('info', 'You have signed out.');
        $this->redirect('login', 303);
    }
}
