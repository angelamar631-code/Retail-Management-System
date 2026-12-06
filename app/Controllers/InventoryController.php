<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Flash;
use App\Models\ProductModel;
use App\Services\FormInput;
use App\Services\InventoryService;

final class InventoryController extends Controller
{
    private ProductModel $products;
    private InventoryService $inventory;

    public function __construct()
    {
        $this->products = new ProductModel();
        $this->inventory = new InventoryService();
    }

    public function stockInForm(): void
    {
        $this->render('inventory/stock_in', [
            'title' => 'Stock In',
            'products' => $this->products->activeOptions(),
        ]);
    }

    public function stockIn(): void
    {
        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Flash::add('danger', 'The form expired. Please try again.');
            $this->redirect('inventory/stock-in');
        }
        try {
            $productId = FormInput::integer($_POST['product_id'] ?? null, 'Product');
            $quantity = FormInput::integer($_POST['quantity'] ?? null, 'Quantity received');
            $unitCost = FormInput::money($_POST['unit_cost'] ?? '', 'Unit cost', true);
            $notes = FormInput::text($_POST['notes'] ?? '', 'Note', 255, false);
            $result = $this->inventory->stockIn($productId, $quantity, $unitCost, $this->actorId(), $notes);
            Flash::add(
                'success',
                'Stock received. Quantity increased from ' . $result['before_quantity'] . ' to ' . $result['after_quantity'] . '.'
            );
            $this->redirect('transactions');
        } catch (\InvalidArgumentException | \RuntimeException $exception) {
            Flash::add('danger', $exception->getMessage());
            $this->redirect('inventory/stock-in');
        }
    }

    public function stockOutForm(): void
    {
        $this->render('inventory/stock_out', [
            'title' => 'Stock Out',
            'products' => $this->products->activeOptions(),
        ]);
    }

    public function stockOut(): void
    {
        if (!Csrf::validate($_POST['_csrf'] ?? null)) {
            Flash::add('danger', 'The form expired. Please try again.');
            $this->redirect('inventory/stock-out');
        }
        try {
            $productId = FormInput::integer($_POST['product_id'] ?? null, 'Product');
            $quantity = FormInput::integer($_POST['quantity'] ?? null, 'Quantity released');
            $reason = FormInput::text($_POST['reason'] ?? '', 'Reason', 255);
            $result = $this->inventory->stockOut($productId, $quantity, $reason, $this->actorId());
            Flash::add(
                'success',
                'Stock released. Quantity decreased from ' . $result['before_quantity'] . ' to ' . $result['after_quantity'] . '.'
            );
            $this->redirect('transactions');
        } catch (\InvalidArgumentException | \RuntimeException $exception) {
            Flash::add('danger', $exception->getMessage());
            $this->redirect('inventory/stock-out');
        }
    }

    private function actorId(): int
    {
        return (int) $_SESSION['user_id'];
    }
}
