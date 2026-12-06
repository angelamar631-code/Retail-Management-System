<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Flash;
use App\Models\AuditLogModel;
use App\Models\SupplierModel;
use App\Services\DatabaseTransaction;
use App\Services\FormInput;
use PDOException;

final class SupplierController extends Controller
{
    private SupplierModel $suppliers;
    private AuditLogModel $auditLogs;

    public function __construct()
    {
        $this->suppliers = new SupplierModel();
        $this->auditLogs = new AuditLogModel();
    }

    public function index(): void
    {
        $search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $perPage = 20;
        $total = $this->suppliers->countSearch($search);
        $pageCount = max(1, (int) ceil($total / $perPage));
        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = min($pageCount, max(1, $requestedPage === false ? 1 : (int) $requestedPage));
        $this->render('suppliers/index', [
            'title' => 'Suppliers',
            'suppliers' => $this->suppliers->search($search, $perPage, ($page - 1) * $perPage),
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
            $this->redirect('suppliers/create');
        }
        $input = $this->postedInput();
        try {
            $data = $this->validated($input);
            DatabaseTransaction::run(Database::connection(), function () use ($data): void {
                $id = $this->suppliers->create($data);
                $this->auditLogs->record($this->actorId(), 'supplier_created', 'supplier', $id, null, $data);
            });
            Flash::add('success', 'Supplier created.');
            $this->redirect('suppliers');
        } catch (\InvalidArgumentException $exception) {
            $this->form(null, $input, [$exception->getMessage()]);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }
            $this->form(null, $input, ['A supplier with that name already exists.']);
        }
    }

    public function editForm(): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $supplier = $id !== false && $id !== null && $id > 0 ? $this->suppliers->find($id) : null;
        if ($supplier === null) {
            Flash::add('warning', 'The requested supplier was not found.');
            $this->redirect('suppliers');
        }
        $this->form($supplier, $supplier, []);
    }

    public function update(): void
    {
        if (!$this->validCsrf()) {
            $this->redirect('suppliers');
        }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $supplier = $id !== false && $id !== null && $id > 0 ? $this->suppliers->find($id) : null;
        if ($supplier === null) {
            Flash::add('warning', 'The requested supplier was not found.');
            $this->redirect('suppliers');
        }
        $input = $this->postedInput();
        try {
            $data = $this->validated($input);
            DatabaseTransaction::run(Database::connection(), function () use ($id, $supplier, $data): void {
                $this->suppliers->update($id, $data);
                $before = [
                    'name' => $supplier['name'],
                    'contact_person' => $supplier['contact_person'],
                    'email' => $supplier['email'],
                    'phone' => $supplier['phone'],
                    'address' => $supplier['address'],
                ];
                $this->auditLogs->record($this->actorId(), 'supplier_updated', 'supplier', $id, $before, $data);
            });
            Flash::add('success', 'Supplier updated.');
            $this->redirect('suppliers');
        } catch (\InvalidArgumentException $exception) {
            $this->form($supplier, $input, [$exception->getMessage()]);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }
            $this->form($supplier, $input, ['A supplier with that name already exists.']);
        }
    }

    public function setStatus(): void
    {
        if (!$this->validCsrf()) {
            $this->redirect('suppliers');
        }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $active = $_POST['is_active'] ?? null;
        $supplier = $id !== false && $id !== null && $id > 0 ? $this->suppliers->find($id) : null;
        if ($supplier === null || !in_array($active, ['0', '1', 0, 1], true)) {
            Flash::add('danger', 'Invalid supplier status request.');
            $this->redirect('suppliers');
        }
        $isActive = (string) $active === '1';
        DatabaseTransaction::run(Database::connection(), function () use ($id, $isActive, $supplier): void {
            $this->suppliers->setActive($id, $isActive);
            $this->auditLogs->record(
                $this->actorId(),
                $isActive ? 'supplier_activated' : 'supplier_deactivated',
                'supplier',
                $id,
                ['is_active' => (int) $supplier['is_active'] === 1],
                ['is_active' => $isActive]
            );
        });
        Flash::add('success', $isActive ? 'Supplier activated.' : 'Supplier deactivated.');
        $this->redirect('suppliers');
    }

    private function postedInput(): array
    {
        return [
            'name' => $_POST['name'] ?? '',
            'contact_person' => $_POST['contact_person'] ?? '',
            'email' => $_POST['email'] ?? '',
            'phone' => $_POST['phone'] ?? '',
            'address' => $_POST['address'] ?? '',
        ];
    }

    private function validated(array $input): array
    {
        $email = FormInput::text($input['email'], 'Email', 150, false);
        if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new \InvalidArgumentException('Enter a valid supplier email address.');
        }
        return [
            'name' => FormInput::text($input['name'], 'Supplier name', 150),
            'contact_person' => FormInput::text($input['contact_person'], 'Contact person', 100, false),
            'email' => $email,
            'phone' => FormInput::text($input['phone'], 'Phone', 30, false),
            'address' => FormInput::text($input['address'], 'Address', 255, false),
        ];
    }

    private function form(?array $supplier, array $input, array $errors): void
    {
        $this->render('suppliers/form', [
            'title' => $supplier === null ? 'Create supplier' : 'Edit supplier',
            'supplier' => $supplier,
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
