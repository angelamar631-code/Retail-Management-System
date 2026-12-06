<section class="page-heading">
    <div><p class="eyebrow mb-2">Administration</p><h1 class="page-title">Audit logs</h1><p class="page-subtitle">Read-only record of account and inventory operations.</p></div>
</section>
<section class="section-card">
    <form class="row g-2 align-items-end mb-3" method="get" action="<?= e(app_url('audit-logs')) ?>">
        <div class="col-sm-8 col-lg-5"><label class="form-label" for="audit-search">Search logs</label><input class="form-control" id="audit-search" name="q" value="<?= e($search) ?>" placeholder="Action, entity, ID, or user"></div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
    </form>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Date</th><th>User</th><th>Action</th><th>Entity</th><th>Request</th><th>Details</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td class="text-nowrap"><?= e(date('Y-m-d H:i:s', strtotime($log['created_at']))) ?></td>
                    <td><?= e($log['user_name'] ?: 'System/unknown') ?></td>
                    <td><?= e($log['action']) ?></td>
                    <td><?= e($log['entity_type']) ?><?= $log['entity_id'] === null ? '' : ' #' . e($log['entity_id']) ?></td>
                    <td><small><?= e($log['http_method'] ?: '') ?> <?= e($log['route'] ?: '') ?><br><?= e($log['ip_address'] ?: '') ?></small></td>
                    <td>
                        <details>
                            <summary>View data</summary>
                            <strong>Before</strong><pre class="small audit-data"><?= e($log['before_data'] ?: '—') ?></pre>
                            <strong>After</strong><pre class="small audit-data"><?= e($log['after_data'] ?: '—') ?></pre>
                        </details>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($logs === []): ?><tr><td colspan="6" class="text-center text-secondary py-4">No audit entries found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-secondary"><?= e($total) ?> log entries</small>
        <?php if ($pageCount > 1): ?><nav aria-label="Audit log pages"><ul class="pagination pagination-sm mb-0"><?php for ($page = 1; $page <= $pageCount; $page++): ?><li class="page-item<?= $page === $currentPage ? ' active' : '' ?>"><a class="page-link" href="<?= e(app_url('audit-logs?' . http_build_query(['q' => $search, 'page' => $page]))) ?>"><?= e($page) ?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
    </div>
</section>
