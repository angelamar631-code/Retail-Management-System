<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Flash;
use App\Models\AuditLogModel;
use App\Models\CategoryModel;
use App\Services\DatabaseTransaction;
use App\Services\FormInput;
use PDOException;

final class CategoryController extends Controller
{
    private CategoryModel $categories;
    private AuditLogModel $auditLogs;

    public function __construct()
    {
        $this->categories = new CategoryModel();
        $this->auditLogs = new AuditLogModel();
    }

    public function index(): void
    {
        $search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $perPage = 20;
        $total = $this->categories->countSearch($search);
        $pageCount = max(1, (int) ceil($total / $perPage));
        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = min($pageCount, max(1, $requestedPage === false ? 1 : (int) $requestedPage));
        $this->render('categories/index', [
            'title' => 'Categories',
            'categories' => $this->categories->search($search, $perPage, ($page - 1) * $perPage),
            'search' => $search,
            'currentPage' => $page,
            'pageCount' => $pageCount,
            'total' => $total,
            'canManage' => $this->canManage(),
        ]);
    }

    public function createForm(): void
    {
        $this->form(null, [], []);
    }

    public function create(): void
    {
        if (!$this->validCsrf()) {
            $this->redirect('categories/create');
        }

        $input = ['name' => $_POST['name'] ?? '', 'description' => $_POST['description'] ?? ''];
        try {
            $data = $this->validated($input);
            DatabaseTransaction::run(Database::connection(), function () use ($data): void {
                $id = $this->categories->create($data['name'], $data['description']);
                $this->auditLogs->record(
                    $this->actorId(),
                    'category_created',
                    'category',
                    $id,
                    null,
                    $data
                );
            });
            Flash::add('success', 'Category created.');
            $this->redirect('categories');
        } catch (\InvalidArgumentException $exception) {
            $this->form(null, $input, [$exception->getMessage()]);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }
            $this->form(null, $input, ['A category with that name already exists.']);
        }
    }

    public function editForm(): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $category = $id !== false && $id !== null && $id > 0 ? $this->categories->find($id) : null;
        if ($category === null) {
            Flash::add('warning', 'The requested category was not found.');
            $this->redirect('categories');
        }
        $this->form($category, $category, []);
    }

    public function update(): void
    {
        if (!$this->validCsrf()) {
            $this->redirect('categories');
        }

        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $category = $id !== false && $id !== null && $id > 0 ? $this->categories->find($id) : null;
        if ($category === null) {
            Flash::add('warning', 'The requested category was not found.');
            $this->redirect('categories');
        }
        $input = ['name' => $_POST['name'] ?? '', 'description' => $_POST['description'] ?? ''];
        try {
            $data = $this->validated($input);
            DatabaseTransaction::run(Database::connection(), function () use ($id, $category, $data): void {
                $this->categories->update($id, $data['name'], $data['description']);
                $this->auditLogs->record(
                    $this->actorId(),
                    'category_updated',
                    'category',
                    $id,
                    ['name' => $category['name'], 'description' => $category['description']],
                    $data
                );
            });
            Flash::add('success', 'Category updated.');
            $this->redirect('categories');
        } catch (\InvalidArgumentException $exception) {
            $this->form($category, $input, [$exception->getMessage()]);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }
            $this->form($category, $input, ['A category with that name already exists.']);
        }
    }

    public function setStatus(): void
    {
        if (!$this->validCsrf()) {
            $this->redirect('categories');
        }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $active = $_POST['is_active'] ?? null;
        $category = $id !== false && $id !== null && $id > 0 ? $this->categories->find($id) : null;
        if ($category === null || !in_array($active, ['0', '1', 0, 1], true)) {
            Flash::add('danger', 'Invalid category status request.');
            $this->redirect('categories');
        }
        $isActive = (string) $active === '1';
        DatabaseTransaction::run(Database::connection(), function () use ($id, $isActive, $category): void {
            $this->categories->setActive($id, $isActive);
            $this->auditLogs->record(
                $this->actorId(),
                $isActive ? 'category_activated' : 'category_deactivated',
                'category',
                $id,
                ['is_active' => (int) $category['is_active'] === 1],
                ['is_active' => $isActive]
            );
        });
        Flash::add('success', $isActive ? 'Category activated.' : 'Category deactivated.');
        $this->redirect('categories');
    }

    private function validated(array $input): array
    {
        return [
            'name' => FormInput::text($input['name'], 'Category name', 100),
            'description' => FormInput::text($input['description'], 'Description', 255, false),
        ];
    }

    private function form(?array $category, array $input, array $errors): void
    {
        $this->render('categories/form', [
            'title' => $category === null ? 'Create category' : 'Edit category',
            'category' => $category,
            'input' => $input,
            'errors' => $errors,
        ]);
    }

    private function validCsrf(): bool
    {
        if (Csrf::validate($_POST['_csrf'] ?? null)) {
            return true;
        }
        Flash::add('danger', 'The form expired. Please try again.');
        return false;
    }

    private function canManage(): bool
    {
        return in_array($_SESSION['auth_user']['role'] ?? '', ['Administrator', 'Manager'], true);
    }

    private function actorId(): int
    {
        return (int) $_SESSION['user_id'];
    }
}
