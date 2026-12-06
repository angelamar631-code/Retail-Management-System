<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Flash;
use App\Models\AuditLogModel;
use App\Models\UserModel;
use App\Services\RolePolicy;
use PDOException;
use Throwable;

final class UserController extends Controller
{
    private UserModel $users;
    private AuditLogModel $audit;
    private RolePolicy $rolePolicy;

    public function __construct()
    {
        $this->users = new UserModel();
        $this->audit = new AuditLogModel();
        $this->rolePolicy = new RolePolicy();
    }

    public function index(): void
    {
        $search = isset($_GET['search']) && is_string($_GET['search'])
            ? trim($_GET['search'])
            : '';
        $this->render('users/index', [
            'title' => 'User management',
            'users' => $this->users->search(substr($search, 0, 100)),
            'search' => substr($search, 0, 100),
        ]);
    }

    public function createForm(): void
    {
        $this->render('users/create', [
            'title' => 'Create user',
            'roles' => $this->users->roles(),
            'formError' => null,
            'formData' => ['name' => '', 'email' => '', 'role_id' => ''],
        ]);
    }

    public function create(): void
    {
        if (!$this->validCsrf()) {
            $this->createFormWithError('Your form session expired. Reload the page and try again.');
            return;
        }

        $data = $this->readProfileInput();
        $password = $this->postString('password');
        $error = $this->validateProfile($data, $password);
        if ($error !== null) {
            $this->createFormWithError($error, $data);
            return;
        }

        $actorId = (int) $_SESSION['user_id'];
        $pdo = Database::connection();
        try {
            $pdo->beginTransaction();
            $id = $this->users->create(
                $data['name'],
                $data['email'],
                password_hash($password, PASSWORD_DEFAULT),
                (int) $data['role_id']
            );
            $this->audit->record($actorId, 'user_create', 'user', $id, null, [
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $data['role_name'],
                'is_active' => 1,
            ]);
            $pdo->commit();
        } catch (PDOException $exception) {
            $this->rollBack($pdo);
            if ((string) $exception->getCode() === '23000') {
                $this->createFormWithError('That email address is already in use.', $data);
                return;
            }
            throw $exception;
        } catch (Throwable $exception) {
            $this->rollBack($pdo);
            throw $exception;
        }

        Flash::add('success', 'The user account was created.');
        $this->redirect('users', 303);
    }

    public function editForm(): void
    {
        $id = $this->queryId();
        $user = $id === null ? null : $this->users->findById($id);
        if ($user === null) {
            http_response_code(404);
            $this->render('errors/404', ['title' => 'User not found']);
            return;
        }

        unset($user['password_hash']);
        $this->render('users/edit', [
            'title' => 'Edit user',
            'user' => $user,
            'roles' => $this->users->roles(),
            'formError' => null,
        ]);
    }

    public function update(): void
    {
        if (!$this->validCsrf()) {
            $this->renderEditError('Your form session expired. Reload the page and try again.');
            return;
        }

        $id = $this->postId();
        $user = $id === null ? null : $this->users->findById($id);
        if ($user === null) {
            http_response_code(404);
            $this->render('errors/404', ['title' => 'User not found']);
            return;
        }

        $data = $this->readProfileInput();
        $error = $this->validateProfile($data);
        if ($error !== null) {
            $this->renderEditError($error, $user, $data);
            return;
        }

        $actorId = (int) $_SESSION['user_id'];
        $actorRole = (string) ($_SESSION['auth_user']['role'] ?? '');
        if (!$this->rolePolicy->mayAssignRole($actorRole, $actorId, $id, $data['role_name'])) {
            $this->renderEditError('You are not allowed to assign that role.', $user, $data);
            return;
        }
        if ($id === $actorId && (int) $user['role_id'] !== (int) $data['role_id']) {
            $this->renderEditError('You cannot change your own role.', $user, $data);
            return;
        }

        $pdo = Database::connection();
        try {
            $pdo->beginTransaction();
            $lockedUser = $this->users->findByIdForUpdate($id);
            if ($lockedUser === null) {
                $pdo->rollBack();
                http_response_code(404);
                $this->render('errors/404', ['title' => 'User not found']);
                return;
            }
            if (
                $lockedUser['role_name'] === 'Administrator'
                && $data['role_name'] !== 'Administrator'
                && (int) $lockedUser['is_active'] === 1
                && count($this->users->activeAdministratorIds()) <= 1
            ) {
                $pdo->rollBack();
                $this->renderEditError('The last active Administrator cannot be demoted.', $lockedUser, $data);
                return;
            }

            $before = $this->auditUserData($lockedUser);
            $this->users->updateProfile($id, $data['name'], $data['email'], (int) $data['role_id']);
            $this->audit->record($actorId, 'user_update', 'user', $id, $before, [
                'name' => $data['name'],
                'email' => $data['email'],
                'role' => $data['role_name'],
                'is_active' => (int) $lockedUser['is_active'],
            ]);
            $pdo->commit();
        } catch (PDOException $exception) {
            $this->rollBack($pdo);
            if ((string) $exception->getCode() === '23000') {
                $this->renderEditError('That email address is already in use.', $user, $data);
                return;
            }
            throw $exception;
        } catch (Throwable $exception) {
            $this->rollBack($pdo);
            throw $exception;
        }

        Flash::add('success', 'The user account was updated.');
        $this->redirect('users', 303);
    }

    public function setStatus(): void
    {
        if (!$this->validCsrf()) {
            Flash::add('danger', 'The request could not be verified. Reload and try again.');
            $this->redirect('users', 303);
        }

        $id = $this->postId();
        $activeValue = $this->postString('is_active');
        if ($id === null || !in_array($activeValue, ['0', '1'], true)) {
            Flash::add('danger', 'The requested account status is invalid.');
            $this->redirect('users', 303);
        }

        $isActive = $activeValue === '1';
        $actorId = (int) $_SESSION['user_id'];
        if ($id === $actorId && !$isActive) {
            Flash::add('danger', 'You cannot deactivate your own account.');
            $this->redirect('users', 303);
        }

        $pdo = Database::connection();
        try {
            $pdo->beginTransaction();
            $user = $this->users->findByIdForUpdate($id);
            if ($user === null) {
                $pdo->rollBack();
                Flash::add('danger', 'The user account could not be found.');
                $this->redirect('users', 303);
            }
            if (
                !$isActive
                && $user['role_name'] === 'Administrator'
                && (int) $user['is_active'] === 1
                && count($this->users->activeAdministratorIds()) <= 1
            ) {
                $pdo->rollBack();
                Flash::add('danger', 'The last active Administrator cannot be deactivated.');
                $this->redirect('users', 303);
            }

            $before = $this->auditUserData($user);
            $this->users->setActive($id, $isActive);
            $this->audit->record($actorId, $isActive ? 'user_activate' : 'user_deactivate', 'user', $id, $before, [
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role_name'],
                'is_active' => $isActive ? 1 : 0,
            ]);
            $pdo->commit();
        } catch (Throwable $exception) {
            $this->rollBack($pdo);
            throw $exception;
        }

        Flash::add('success', $isActive ? 'The account was activated.' : 'The account was deactivated.');
        $this->redirect('users', 303);
    }

    public function resetPassword(): void
    {
        if (!$this->validCsrf()) {
            $this->renderEditError('Your form session expired. Reload the page and try again.');
            return;
        }

        $id = $this->postId();
        $user = $id === null ? null : $this->users->findById($id);
        if ($user === null) {
            http_response_code(404);
            $this->render('errors/404', ['title' => 'User not found']);
            return;
        }

        $password = $this->postString('password');
        $confirmation = $this->postString('password_confirmation');
        if (strlen($password) < 12 || strlen($password) > 255) {
            $this->renderEditError('Passwords must be between 12 and 255 characters.', $user);
            return;
        }
        if (!hash_equals($password, $confirmation)) {
            $this->renderEditError('The password confirmation does not match.', $user);
            return;
        }

        $pdo = Database::connection();
        try {
            $pdo->beginTransaction();
            $this->users->resetPassword($id, password_hash($password, PASSWORD_DEFAULT));
            $this->audit->record((int) $_SESSION['user_id'], 'password_reset', 'user', $id);
            $pdo->commit();
        } catch (Throwable $exception) {
            $this->rollBack($pdo);
            throw $exception;
        }

        Flash::add('success', 'The password was reset.');
        $this->redirect('users/edit?id=' . $id, 303);
    }

    private function validCsrf(): bool
    {
        return Csrf::validate($_POST['_csrf'] ?? null);
    }

    private function createFormWithError(string $error, array $data = ['name' => '', 'email' => '', 'role_id' => '']): void
    {
        $this->render('users/create', [
            'title' => 'Create user',
            'roles' => $this->users->roles(),
            'formError' => $error,
            'formData' => $data,
        ]);
    }

    private function renderEditError(string $error, ?array $user = null, ?array $data = null): void
    {
        $id = $user === null ? $this->postId() : (int) $user['id'];
        $user = $user ?? ($id === null ? null : $this->users->findById($id));
        if ($user === null) {
            http_response_code(404);
            $this->render('errors/404', ['title' => 'User not found']);
            return;
        }

        unset($user['password_hash']);
        if ($data !== null) {
            $user['name'] = $data['name'];
            $user['email'] = $data['email'];
            $user['role_id'] = $data['role_id'];
        }
        $this->render('users/edit', [
            'title' => 'Edit user',
            'user' => $user,
            'roles' => $this->users->roles(),
            'formError' => $error,
        ]);
    }

    private function readProfileInput(): array
    {
        $name = trim($this->postString('name'));
        $email = strtolower(trim($this->postString('email')));
        $roleId = trim($this->postString('role_id'));
        $role = ctype_digit($roleId) ? $this->users->findRoleById((int) $roleId) : null;

        return [
            'name' => $name,
            'email' => $email,
            'role_id' => $roleId,
            'role_name' => $role['name'] ?? '',
        ];
    }

    private function validateProfile(array $data, ?string $password = null): ?string
    {
        if ($data['name'] === '' || strlen($data['name']) > 100) {
            return 'Name is required and must be no more than 100 characters.';
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || strlen($data['email']) > 150) {
            return 'Enter a valid email address no longer than 150 characters.';
        }
        if ($data['role_name'] === '') {
            return 'Select a valid role.';
        }
        if ($password !== null && (strlen($password) < 12 || strlen($password) > 255)) {
            return 'Passwords must be between 12 and 255 characters.';
        }

        return null;
    }

    private function postString(string $key): string
    {
        return isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';
    }

    private function postId(): ?int
    {
        $value = $this->postString('id');
        return ctype_digit($value) && (int) $value > 0 ? (int) $value : null;
    }

    private function queryId(): ?int
    {
        $value = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : '';
        return ctype_digit($value) && (int) $value > 0 ? (int) $value : null;
    }

    private function auditUserData(array $user): array
    {
        return [
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role_name'],
            'is_active' => (int) $user['is_active'],
        ];
    }

    private function rollBack(\PDO $pdo): void
    {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
    }
}
