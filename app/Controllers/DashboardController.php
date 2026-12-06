<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\DashboardModel;
use App\Models\StockTransactionModel;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $dashboard = new DashboardModel();
        $transactions = new StockTransactionModel();
        $role = $_SESSION['auth_user']['role'] ?? '';
        $this->render('dashboard/index', [
            'title' => 'Dashboard',
            'summary' => $dashboard->summary(),
            'stockMovements' => $dashboard->stockMovementsLastSevenDays(),
            'lowStockProducts' => $dashboard->lowStockProducts(),
            'recentTransactions' => $transactions->recent(),
            'canManageCatalog' => in_array($role, ['Administrator', 'Manager'], true),
        ]);
    }
}
