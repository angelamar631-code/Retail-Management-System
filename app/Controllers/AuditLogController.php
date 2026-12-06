<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\AuditLogModel;

final class AuditLogController extends Controller
{
    private AuditLogModel $auditLogs;

    public function __construct()
    {
        $this->auditLogs = new AuditLogModel();
    }

    public function index(): void
    {
        $search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
        $perPage = 25;
        $total = $this->auditLogs->countSearch($search);
        $pageCount = max(1, (int) ceil($total / $perPage));
        $requestedPage = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
        $page = min($pageCount, max(1, $requestedPage === false ? 1 : (int) $requestedPage));
        $this->render('audit_logs/index', [
            'title' => 'Audit logs',
            'logs' => $this->auditLogs->search($search, $perPage, ($page - 1) * $perPage),
            'search' => $search,
            'currentPage' => $page,
            'pageCount' => $pageCount,
            'total' => $total,
        ]);
    }
}
