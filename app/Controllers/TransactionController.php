<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Flash;
use App\Models\StockTransactionModel;
use App\Services\FormInput;

final class TransactionController extends Controller
{
    private StockTransactionModel $transactions;

    public function __construct()
    {
        $this->transactions = new StockTransactionModel();
    }

    public function index(): void
    {
        $filters = [
            'type' => is_string($_GET['type'] ?? null) ? $_GET['type'] : '',
            'search' => is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '',
            'from' => '',
            'to' => '',
            'to_exclusive' => '',
        ];
        try {
            $filters['from'] = FormInput::date($_GET['from'] ?? null, 'Start date') ?? '';
            $filters['to'] = FormInput::date($_GET['to'] ?? null, 'End date') ?? '';
            if ($filters['from'] !== '' && $filters['to'] !== '' && $filters['from'] > $filters['to']) {
                throw new \InvalidArgumentException('Start date cannot be later than end date.');
            }
            if ($filters['to'] !== '') {
                $filters['to_exclusive'] = (new \DateTimeImmutable($filters['to']))->modify('+1 day')->format('Y-m-d');
            }
        } catch (\InvalidArgumentException $exception) {
            Flash::add('warning', $exception->getMessage());
            $filters['from'] = '';
            $filters['to'] = '';
            $filters['to_exclusive'] = '';
        }

        $perPage = 25;
        $total = $this->transactions->countSearch($filters);
        $pageCount = max(1, (int) ceil($total / $perPage));
        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = min($pageCount, max(1, $requestedPage === false ? 1 : (int) $requestedPage));
        $this->render('transactions/index', [
            'title' => 'Transaction History',
            'transactions' => $this->transactions->search($filters, $perPage, ($page - 1) * $perPage),
            'filters' => $filters,
            'currentPage' => $page,
            'pageCount' => $pageCount,
            'total' => $total,
        ]);
    }
}
