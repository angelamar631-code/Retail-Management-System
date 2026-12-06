<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Flash;
use App\Models\AdjustmentRequestModel;
use App\Services\AdjustmentService;
use App\Services\FormInput;

final class AdjustmentController extends Controller
{
    private AdjustmentRequestModel $requests;
    private AdjustmentService $adjustments;

    public function __construct()
    {
        $this->requests = new AdjustmentRequestModel();
        $this->adjustments = new AdjustmentService();
    }

    public function index(): void
    {
        $status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
        if (!in_array($status, ['', 'pending', 'approved', 'rejected'], true)) {
            $status = '';
        }
        $search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $perPage = 20;
        $total = $this->requests->countSearch($status, $search);
        $pageCount = max(1, (int) ceil($total / $perPage));
        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = min($pageCount, max(1, $requestedPage === false ? 1 : (int) $requestedPage));
        $this->render('adjustments/index', [
            'title' => 'Adjustment requests',
            'requests' => $this->requests->search($status, $search, $perPage, ($page - 1) * $perPage),
            'status' => $status,
            'search' => $search,
            'currentPage' => $page,
            'pageCount' => $pageCount,
            'total' => $total,
            'canReview' => in_array($_SESSION['auth_user']['role'] ?? '', ['Administrator', 'Manager'], true),
            'actorId' => (int) $_SESSION['user_id'],
        ]);
    }

    public function createForm(): void
    {
        $this->render('adjustments/create', [
            'title' => 'Request stock adjustment',
            'products' => $this->requests->activeProducts(),
            'errors' => [],
            'input' => ['product_id' => '', 'target_quantity' => '', 'reason' => ''],
        ]);
    }

    public function create(): void
    {
        if (!$this->validCsrf()) {
            $this->redirect('adjustments/create');
        }
        try {
            $productId = FormInput::integer($_POST['product_id'] ?? null, 'Product');
            $target = FormInput::integer($_POST['target_quantity'] ?? null, 'Target quantity', true);
            $reason = FormInput::text($_POST['reason'] ?? null, 'Reason', 255);
            $this->adjustments->request($productId, $target, $reason, $this->actorId());
            Flash::add('success', 'Adjustment request submitted for review.');
            $this->redirect('adjustments');
        } catch (\InvalidArgumentException | \RuntimeException $exception) {
            Flash::add('danger', $exception->getMessage());
            $this->redirect('adjustments/create');
        }
    }

    public function approve(): void
    {
        if (!$this->validCsrf()) {
            $this->redirect('adjustments');
        }
        try {
            $requestId = FormInput::integer($_POST['id'] ?? null, 'Adjustment request');
            $notes = FormInput::text($_POST['review_notes'] ?? '', 'Approval notes', 255, false);
            $result = $this->adjustments->approve($requestId, $this->actorId(), $notes);
            if ($result['status'] === 'rejected') {
                Flash::add('warning', 'The product is inactive, so the pending adjustment was rejected with an explanation.');
            } elseif (!$result['changed']) {
                Flash::add('success', 'Adjustment approved. The requested quantity already matched current stock; no stock transaction was created.');
            } else {
                Flash::add(
                    'success',
                    'Adjustment approved. Quantity changed from ' . $result['before'] . ' to ' . $result['after'] . '.'
                );
            }
        } catch (\InvalidArgumentException | \RuntimeException $exception) {
            Flash::add('danger', $exception->getMessage());
        }
        $this->redirect('adjustments');
    }

    public function reject(): void
    {
        if (!$this->validCsrf()) {
            $this->redirect('adjustments');
        }
        try {
            $requestId = FormInput::integer($_POST['id'] ?? null, 'Adjustment request');
            $reason = FormInput::text($_POST['review_notes'] ?? null, 'Rejection explanation', 255);
            $this->adjustments->reject($requestId, $this->actorId(), $reason);
            Flash::add('success', 'Adjustment request rejected.');
        } catch (\InvalidArgumentException | \RuntimeException $exception) {
            Flash::add('danger', $exception->getMessage());
        }
        $this->redirect('adjustments');
    }

    private function validCsrf(): bool
    {
        if (Csrf::validate($_POST['_csrf'] ?? null)) {
            return true;
        }
        Flash::add('danger', 'The form expired. Please try again.');
        return false;
    }

    private function actorId(): int
    {
        return (int) $_SESSION['user_id'];
    }
}
