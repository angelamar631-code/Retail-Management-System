<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Flash;
use App\Models\AuditLogModel;
use App\Models\CategoryModel;
use App\Models\ProductModel;
use App\Models\SupplierModel;
use App\Services\DatabaseTransaction;
use App\Services\FormInput;
use App\Services\ProductStatusService;
use PDOException;

final class ProductController extends Controller
{
    private ProductModel $products;
    private CategoryModel $categories;
    private SupplierModel $suppliers;
    private AuditLogModel $auditLogs;

    public function __construct()
    {
        $this->products = new ProductModel();
        $this->categories = new CategoryModel();
        $this->suppliers = new SupplierModel();
        $this->auditLogs = new AuditLogModel();
    }

    public function index(): void
    {
        $search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $perPage = 20;
        $total = $this->products->countSearch($search);
        $pageCount = max(1, (int) ceil($total / $perPage));
        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = min($pageCount, max(1, $requestedPage === false ? 1 : (int) $requestedPage));
        $this->render('products/index', [
            'title' => 'Products',
            'products' => $this->products->search($search, $perPage, ($page - 1) * $perPage),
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
            $this->redirect('products/create');
        }
        $input = $this->postedInput();
        try {
            $data = $this->validated($input, null);
            DatabaseTransaction::run(Database::connection(), function () use ($data): void {
                $id = $this->products->create($data);
                $this->auditLogs->record(
                    $this->actorId(),
                    'product_created',
                    'product',
                    $id,
                    null,
                    $data
                );
            });
            Flash::add('success', 'Product created with zero stock. Record initial inventory using Stock In.');
            $this->redirect('products');
        } catch (\InvalidArgumentException $exception) {
            $this->form(null, $input, [$exception->getMessage()]);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }
            $this->form(null, $input, ['The SKU is already in use or a selected reference is no longer available.']);
        }
    }

    public function editForm(): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $product = $id !== false && $id !== null && $id > 0 ? $this->products->find($id) : null;
        if ($product === null) {
            Flash::add('warning', 'The requested product was not found.');
            $this->redirect('products');
        }
        $this->form($product, $product, []);
    }

    public function update(): void
    {
        if (!$this->validCsrf()) {
            $this->redirect('products');
        }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $product = $id !== false && $id !== null && $id > 0 ? $this->products->find($id) : null;
        if ($product === null) {
            Flash::add('warning', 'The requested product was not found.');
            $this->redirect('products');
        }
        $input = $this->postedInput();
        try {
            $data = $this->validated($input, $product);
            DatabaseTransaction::run(Database::connection(), function () use ($id, $product, $data): void {
                $this->products->update($id, $data);
                $before = [
                    'sku' => $product['sku'],
                    'name' => $product['name'],
                    'category_id' => (int) $product['category_id'],
                    'supplier_id' => $product['supplier_id'] === null ? null : (int) $product['supplier_id'],
                    'description' => $product['description'],
                    'unit' => $product['unit'],
                    'cost_price' => $product['cost_price'],
                    'selling_price' => $product['selling_price'],
                    'reorder_level' => (int) $product['reorder_level'],
                ];
                $this->auditLogs->record($this->actorId(), 'product_updated', 'product', $id, $before, $data);
            });
            Flash::add('success', 'Product details updated. Inventory quantity is managed through stock movements.');
            $this->redirect('products');
        } catch (\InvalidArgumentException $exception) {
            $this->form($product, $input, [$exception->getMessage()]);
        } catch (PDOException $exception) {
            if ((string) $exception->getCode() !== '23000') {
                throw $exception;
            }
            $this->form($product, $input, ['The SKU is already in use or a selected reference is no longer available.']);
        }
    }

    public function setStatus(): void
    {
        if (!$this->validCsrf()) {
            $this->redirect('products');
        }
        $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
        $active = $_POST['is_active'] ?? null;
        if ($id === false || $id === null || $id < 1 || !in_array($active, ['0', '1', 0, 1], true)) {
            Flash::add('danger', 'Invalid product status request.');
            $this->redirect('products');
        }
        try {
            (new ProductStatusService())->setActive($id, (string) $active === '1', $this->actorId());
        } catch (\RuntimeException $exception) {
            Flash::add('danger', $exception->getMessage());
            $this->redirect('products');
        }
        Flash::add(
            'success',
            (string) $active === '1'
                ? 'Product activated.'
                : 'Product deactivated. Any pending adjustment requests were rejected with an explanation.'
        );
        $this->redirect('products');
    }

    private function postedInput(): array
    {
        return [
            'sku' => $_POST['sku'] ?? '',
            'name' => $_POST['name'] ?? '',
            'category_id' => $_POST['category_id'] ?? '',
            'supplier_id' => $_POST['supplier_id'] ?? '',
            'description' => $_POST['description'] ?? '',
            'unit' => $_POST['unit'] ?? '',
            'cost_price' => $_POST['cost_price'] ?? '',
            'selling_price' => $_POST['selling_price'] ?? '',
            'reorder_level' => $_POST['reorder_level'] ?? '0',
        ];
    }

    private function validated(array $input, ?array $existing): array
    {
        $categoryId = FormInput::integer($input['category_id'], 'Category');
        if (
            !$this->categories->isActive($categoryId)
            && ($existing === null || $categoryId !== (int) $existing['category_id'])
        ) {
            throw new \InvalidArgumentException('Choose an active category.');
        }

        $supplierId = null;
        if (!is_string($input['supplier_id']) && !is_int($input['supplier_id'])) {
            throw new \InvalidArgumentException('Supplier selection is invalid.');
        }
        if (trim((string) $input['supplier_id']) !== '') {
            $supplierId = FormInput::integer($input['supplier_id'], 'Supplier');
            if (
                !$this->suppliers->isActive($supplierId)
                && ($existing === null || $supplierId !== (int) ($existing['supplier_id'] ?? 0))
            ) {
                throw new \InvalidArgumentException('Choose an active supplier or leave the field blank.');
            }
        }

        $costPrice = FormInput::money($input['cost_price'], 'Cost price', true) ?? '0.00';
        return [
            'category_id' => $categoryId,
            'supplier_id' => $supplierId,
            'sku' => FormInput::text($input['sku'], 'SKU', 50),
            'name' => FormInput::text($input['name'], 'Product name', 150),
            'description' => FormInput::text($input['description'], 'Description', 5000, false),
            'unit' => FormInput::text($input['unit'], 'Unit', 30),
            'cost_price' => $costPrice,
            'selling_price' => FormInput::money($input['selling_price'], 'Unit price'),
            'reorder_level' => FormInput::integer($input['reorder_level'], 'Minimum stock level', true),
        ];
    }

    private function form(?array $product, array $input, array $errors): void
    {
        $this->render('products/form', [
            'title' => $product === null ? 'Create product' : 'Edit product',
            'product' => $product,
            'input' => $input,
            'errors' => $errors,
            'categories' => $this->categories->activeOptions($product === null ? null : (int) $product['category_id']),
            'suppliers' => $this->suppliers->activeOptions(
                $product === null || $product['supplier_id'] === null ? null : (int) $product['supplier_id']
            ),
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
