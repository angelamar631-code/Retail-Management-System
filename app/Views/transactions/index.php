<section class="page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><p class="eyebrow mb-2">Inventory movement</p><h1 class="page-title">Transaction History</h1><p class="page-subtitle">Stock movement entries are permanent and cannot be edited or deleted through the application.</p></div>
    <div class="d-flex gap-2"><a class="btn btn-primary" href="<?= e(app_url('inventory/stock-in')) ?>">Stock In</a><a class="btn btn-outline-primary" href="<?= e(app_url('inventory/stock-out')) ?>">Stock Out</a></div>
</section>
<section class="section-card">
    <form class="row g-2 align-items-end mb-3" method="get" action="<?= e(app_url('transactions')) ?>">
        <div class="col-12 col-md-5"><label class="form-label" for="q">Search</label><input class="form-control" id="q" name="q" value="<?= e($filters['search']) ?>" placeholder="Product, reason, reference, or user"></div>
        <div class="col-6 col-md-2"><label class="form-label" for="type">Movement</label><select class="form-select" id="type" name="type"><option value="">All</option><option value="stock_in" <?= $filters['type'] === 'stock_in' ? 'selected' : '' ?>>Stock In</option><option value="stock_out" <?= $filters['type'] === 'stock_out' ? 'selected' : '' ?>>Stock Out</option><option value="adjustment_increase" <?= $filters['type'] === 'adjustment_increase' ? 'selected' : '' ?>>Adjustment +</option><option value="adjustment_decrease" <?= $filters['type'] === 'adjustment_decrease' ? 'selected' : '' ?>>Adjustment −</option></select></div>
        <div class="col-6 col-md-2"><label class="form-label" for="from">From</label><input class="form-control" id="from" type="date" name="from" value="<?= e($filters['from']) ?>"></div>
        <div class="col-6 col-md-2"><label class="form-label" for="to">To</label><input class="form-control" id="to" type="date" name="to" value="<?= e($filters['to']) ?>"></div>
        <div class="col-6 col-md-1"><button class="btn btn-outline-primary w-100" type="submit">Filter</button></div>
    </form>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Date</th><th>Product</th><th>Type</th><th>Change</th><th>Before</th><th>After</th><th>Reason / note</th><th>Recorded by</th></tr></thead>
            <tbody>
            <?php foreach ($transactions as $transaction): ?>
                <tr>
                    <td class="text-nowrap"><?= e(date('Y-m-d H:i', strtotime($transaction['created_at']))) ?></td>
                    <td><strong><?= e($transaction['product_name_snapshot']) ?></strong><small class="d-block text-secondary"><?= e($transaction['product_sku_snapshot']) ?></small></td>
                    <td><span class="badge text-bg-<?= in_array($transaction['transaction_type'], ['stock_in', 'adjustment_increase'], true) ? 'success' : (in_array($transaction['transaction_type'], ['stock_out', 'adjustment_decrease'], true) ? 'warning' : 'secondary') ?>"><?= match ($transaction['transaction_type']) { 'stock_in' => 'Stock In', 'stock_out' => 'Stock Out', 'adjustment_increase' => 'Adjustment increase', 'adjustment_decrease' => 'Adjustment decrease', default => 'Unknown' } ?></span></td>
                    <td class="<?= (int) $transaction['quantity_change'] > 0 ? 'text-success' : 'text-danger' ?> fw-semibold"><?= (int) $transaction['quantity_change'] > 0 ? '+' : '' ?><?= e($transaction['quantity_change']) ?></td>
                    <td><?= e($transaction['before_quantity']) ?></td><td><?= e($transaction['after_quantity']) ?></td>
                    <td><?= e($transaction['notes'] ?: '—') ?></td><td><?= e($transaction['performed_by_name']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($transactions === []): ?><tr><td colspan="8" class="text-center text-secondary py-4">No stock transactions match these filters.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-secondary"><?= e($total) ?> transactions</small>
        <?php if ($pageCount > 1): ?>
            <nav aria-label="Transaction pages"><ul class="pagination pagination-sm mb-0"><?php for ($page = 1; $page <= $pageCount; $page++): ?>
                <li class="page-item<?= $page === $currentPage ? ' active' : '' ?>"><a class="page-link" href="<?= e(app_url('transactions?' . http_build_query(['q' => $filters['search'], 'type' => $filters['type'], 'from' => $filters['from'], 'to' => $filters['to'], 'page' => $page]))) ?>"><?= e($page) ?></a></li>
            <?php endfor; ?></ul></nav>
        <?php endif; ?>
    </div>
</section>
