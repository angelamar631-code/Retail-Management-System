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
        $this->render('dashboard/index', [
            'title' => 'Dashboard',
            'summary' => $dashboard->summary(),
            'recentTransactions' => $transactions->recent(),
        ]);
    }
}
