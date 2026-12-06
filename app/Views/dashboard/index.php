<section class="page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><p class="eyebrow mb-2">Overview</p><h1 class="page-title">Inventory dashboard</h1><p class="page-subtitle">A current view of products, suppliers, categories, and stock movement.</p></div>
    <span class="environment-badge"><span class="status-dot" aria-hidden="true"></span> Live inventory data</span>
</section>

<section class="row g-3 mb-4" aria-label="Inventory summary">
    <div class="col-6 col-xl"><article class="section-card h-100"><p class="eyebrow mb-2">Active products</p><div class="display-6 fw-semibold"><?= e($summary['products']) ?></div><a class="small" href="<?= e(app_url('products')) ?>">View products</a></article></div>
    <div class="col-6 col-xl"><article class="section-card h-100"><p class="eyebrow mb-2">Categories</p><div class="display-6 fw-semibold"><?= e($summary['categories']) ?></div><a class="small" href="<?= e(app_url('categories')) ?>">View categories</a></article></div>
    <div class="col-6 col-xl"><article class="section-card h-100"><p class="eyebrow mb-2">Suppliers</p><div class="display-6 fw-semibold"><?= e($summary['suppliers']) ?></div><a class="small" href="<?= e(app_url('suppliers')) ?>">View suppliers</a></article></div>
    <div class="col-6 col-xl"><article class="section-card h-100"><p class="eyebrow mb-2">Low stock</p><div class="display-6 fw-semibold text-warning"><?= e($summary['low_stock']) ?></div><span class="small text-secondary">Above zero, at or below minimum</span></article></div>
    <div class="col-6 col-xl"><article class="section-card h-100"><p class="eyebrow mb-2">Out of stock</p><div class="display-6 fw-semibold text-danger"><?= e($summary['out_of_stock']) ?></div><span class="small text-secondary">Active products at zero</span></article></div>
</section>

<section class="section-card">
    <div class="section-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div><p class="eyebrow mb-1">Latest activity</p><h2 class="section-title">Recent stock transactions</h2></div>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(app_url('transactions')) ?>">View all history</a>
    </div>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Product</th><th>Type</th><th>Quantity change</th><th>Resulting quantity</th><th>Recorded by</th><th>Date</th></tr></thead>
            <tbody>
            <?php foreach ($recentTransactions as $transaction): ?>
                <tr>
                    <td><strong><?= e($transaction['product_name_snapshot']) ?></strong><small class="d-block text-secondary"><?= e($transaction['product_sku_snapshot']) ?></small></td>
                    <td><span class="badge text-bg-<?= in_array($transaction['transaction_type'], ['stock_in', 'adjustment_increase'], true) ? 'success' : (in_array($transaction['transaction_type'], ['stock_out', 'adjustment_decrease'], true) ? 'warning' : 'secondary') ?>"><?= match ($transaction['transaction_type']) { 'stock_in' => 'Stock In', 'stock_out' => 'Stock Out', 'adjustment_increase' => 'Adjustment increase', 'adjustment_decrease' => 'Adjustment decrease', default => 'Unknown' } ?></span></td>
                    <td class="<?= (int) $transaction['quantity_change'] > 0 ? 'text-success' : 'text-danger' ?> fw-semibold"><?= (int) $transaction['quantity_change'] > 0 ? '+' : '' ?><?= e($transaction['quantity_change']) ?></td>
                    <td><?= e($transaction['after_quantity']) ?></td><td><?= e($transaction['performed_by_name']) ?></td>
                    <td class="text-nowrap"><?= e(date('Y-m-d H:i', strtotime($transaction['created_at']))) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($recentTransactions === []): ?><tr><td colspan="6" class="text-center text-secondary py-4">No stock movement has been recorded yet.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
