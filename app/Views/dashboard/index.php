<?php
$activeProductCount = (int) $summary['products'];
$inventoryStatuses = [
    ['label' => 'In stock', 'count' => (int) $summary['in_stock'], 'class' => 'in-stock'],
    ['label' => 'Low stock', 'count' => (int) $summary['low_stock'], 'class' => 'low-stock'],
    ['label' => 'Out of stock', 'count' => (int) $summary['out_of_stock'], 'class' => 'out-of-stock'],
];
$movementMax = 0;
foreach ($stockMovements as $movement) {
    $movementMax = max($movementMax, (int) $movement['stock_in'], (int) $movement['stock_out']);
}
$metricCards = [
    ['label' => 'Active products', 'value' => $summary['products'], 'description' => 'Available in the catalog', 'icon' => '▤', 'tone' => 'blue', 'href' => 'products', 'link' => 'View products'],
    ['label' => 'Categories', 'value' => $summary['categories'], 'description' => 'Groups in your catalog', 'icon' => '◫', 'tone' => 'purple', 'href' => 'categories', 'link' => 'View categories'],
    ['label' => 'Suppliers', 'value' => $summary['suppliers'], 'description' => 'Supplier records', 'icon' => '♧', 'tone' => 'teal', 'href' => 'suppliers', 'link' => 'View suppliers'],
    ['label' => 'Low stock', 'value' => $summary['low_stock'], 'description' => 'Above zero, at or below reorder level', 'icon' => '△', 'tone' => 'amber', 'href' => 'products', 'link' => 'Review inventory'],
    ['label' => 'Out of stock', 'value' => $summary['out_of_stock'], 'description' => 'Active products with no units', 'icon' => '⊘', 'tone' => 'red', 'href' => 'products', 'link' => 'Review inventory'],
];
$quickActions = [];
if ($canManageCatalog) {
    $quickActions[] = ['label' => 'Add product', 'description' => 'Create a catalog item', 'icon' => '▤', 'href' => 'products/create', 'tone' => 'blue'];
}
$quickActions[] = ['label' => 'Stock In', 'description' => 'Record received stock', 'icon' => '＋', 'href' => 'inventory/stock-in', 'tone' => 'teal'];
$quickActions[] = ['label' => 'Stock Out', 'description' => 'Record released stock', 'icon' => '−', 'href' => 'inventory/stock-out', 'tone' => 'amber'];
if ($canManageCatalog) {
    $quickActions[] = ['label' => 'Add supplier', 'description' => 'Create a supplier record', 'icon' => '♧', 'href' => 'suppliers/create', 'tone' => 'purple'];
}
$transactionTypes = [
    'stock_in' => ['label' => 'Stock In', 'class' => 'in'],
    'stock_out' => ['label' => 'Stock Out', 'class' => 'out'],
    'adjustment_increase' => ['label' => 'Adjustment increase', 'class' => 'in'],
    'adjustment_decrease' => ['label' => 'Adjustment decrease', 'class' => 'out'],
];
?>

<section class="page-heading d-flex flex-wrap justify-content-between align-items-start gap-3 dashboard-heading">
    <div><p class="eyebrow mb-2">Overview</p><h1 class="page-title">Inventory dashboard</h1><p class="page-subtitle">A current view of products, suppliers, categories, and stock movement.</p></div>
    <span class="environment-badge"><span class="status-dot" aria-hidden="true"></span> Live inventory data</span>
</section>

<section class="row row-cols-2 row-cols-md-3 row-cols-xxl-5 g-3 mb-4 dashboard-kpi-grid" aria-label="Inventory summary">
    <?php foreach ($metricCards as $metric): ?>
        <div class="col">
            <article class="dashboard-kpi-card dashboard-kpi-card--<?= e($metric['tone']) ?>">
                <div class="dashboard-kpi-heading">
                    <span class="dashboard-kpi-label"><?= e($metric['label']) ?></span>
                    <span class="dashboard-kpi-icon" aria-hidden="true"><?= e($metric['icon']) ?></span>
                </div>
                <div class="dashboard-kpi-value"><?= e($metric['value']) ?></div>
                <p class="dashboard-kpi-description"><?= e($metric['description']) ?></p>
                <a class="dashboard-kpi-link" href="<?= e(app_url($metric['href'])) ?>"><?= e($metric['link']) ?><span aria-hidden="true">→</span></a>
            </article>
        </div>
    <?php endforeach; ?>
</section>

<section class="dashboard-actions section-card mb-4" aria-labelledby="dashboard-actions-title">
    <div class="dashboard-section-heading">
        <div><p class="eyebrow mb-1">Shortcuts</p><h2 class="section-title" id="dashboard-actions-title">Quick actions</h2></div>
    </div>
    <div class="row row-cols-2 row-cols-xxl-4 g-2">
        <?php foreach ($quickActions as $action): ?>
            <div class="col">
                <a class="dashboard-action dashboard-action--<?= e($action['tone']) ?>" href="<?= e(app_url($action['href'])) ?>">
                    <span class="dashboard-action-icon" aria-hidden="true"><?= e($action['icon']) ?></span>
                    <span class="dashboard-action-copy"><strong><?= e($action['label']) ?></strong><small><?= e($action['description']) ?></small></span>
                    <span class="dashboard-action-arrow" aria-hidden="true">→</span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="row g-3 mb-4 dashboard-analytics" aria-label="Inventory analytics">
    <div class="col-12 col-xl-7">
        <article class="section-card dashboard-panel h-100">
            <div class="dashboard-section-heading">
                <div><p class="eyebrow mb-1">Last seven days</p><h2 class="section-title">Stock movement</h2></div>
                <span class="dashboard-panel-caption">Units moved by day</span>
            </div>
            <?php if ($stockMovements === []): ?>
                <div class="dashboard-empty-state" role="status">
                    <span class="dashboard-empty-icon" aria-hidden="true">⇄</span>
                    <strong>No stock movement in the last seven days</strong>
                    <p>New Stock In, Stock Out, or approved adjustments will appear here.</p>
                </div>
            <?php else: ?>
                <div class="dashboard-chart" role="img" aria-label="Stock In and Stock Out quantities for days with recorded activity in the last seven days">
                    <?php foreach ($stockMovements as $movement): ?>
                        <?php
                        $inbound = max(0, (int) $movement['stock_in']);
                        $outbound = max(0, (int) $movement['stock_out']);
                        $inboundHeight = $inbound > 0 ? max(4, (int) round($inbound / $movementMax * 100)) : 0;
                        $outboundHeight = $outbound > 0 ? max(4, (int) round($outbound / $movementMax * 100)) : 0;
                        $dateValue = (string) $movement['movement_date'];
                        ?>
                        <div class="dashboard-chart-column">
                            <span class="visually-hidden"><?= e(date('D, M j', strtotime($dateValue))) ?>: quantity increased by <?= e($inbound) ?> units and decreased by <?= e($outbound) ?> units.</span>
                            <div class="dashboard-chart-bars" aria-hidden="true">
                                <span class="dashboard-chart-bar dashboard-chart-bar--in" style="height: <?= e($inboundHeight) ?>%" title="Stock In: <?= e($inbound) ?>"></span>
                                <span class="dashboard-chart-bar dashboard-chart-bar--out" style="height: <?= e($outboundHeight) ?>%" title="Stock Out: <?= e($outbound) ?>"></span>
                            </div>
                            <span class="dashboard-chart-day"><?= e(date('D', strtotime($dateValue))) ?></span>
                            <span class="dashboard-chart-date"><?= e(date('M j', strtotime($dateValue))) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="dashboard-chart-legend" aria-hidden="true">
                    <span><i class="dashboard-legend-dot dashboard-legend-dot--in"></i>Quantity increase</span>
                    <span><i class="dashboard-legend-dot dashboard-legend-dot--out"></i>Quantity decrease</span>
                </div>
            <?php endif; ?>
        </article>
    </div>
    <div class="col-12 col-xl-5">
        <article class="section-card dashboard-panel h-100">
            <div class="dashboard-section-heading">
                <div><p class="eyebrow mb-1">Active products</p><h2 class="section-title">Inventory status</h2></div>
                <span class="dashboard-panel-caption"><?= e($activeProductCount) ?> total</span>
            </div>
            <?php if ($activeProductCount === 0): ?>
                <div class="dashboard-empty-state dashboard-empty-state--compact" role="status">
                    <span class="dashboard-empty-icon" aria-hidden="true">▤</span>
                    <strong>No active products</strong>
                    <p>Inventory status will appear after products are added.</p>
                </div>
            <?php else: ?>
                <div class="dashboard-status-meter" role="img" aria-label="Inventory status: <?= e($summary['in_stock']) ?> in stock, <?= e($summary['low_stock']) ?> low stock, <?= e($summary['out_of_stock']) ?> out of stock">
                    <?php foreach ($inventoryStatuses as $status): ?>
                        <?php if ($status['count'] > 0): ?>
                            <?php $statusWidth = round($status['count'] / $activeProductCount * 100, 2); ?>
                            <span class="dashboard-status-segment dashboard-status-segment--<?= e($status['class']) ?>" style="width: <?= e($statusWidth) ?>%"></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <ul class="dashboard-status-list">
                    <?php foreach ($inventoryStatuses as $status): ?>
                        <li><span><i class="dashboard-legend-dot dashboard-legend-dot--<?= e($status['class']) ?>"></i><?= e($status['label']) ?></span><strong><?= e($status['count']) ?></strong></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </article>
    </div>
</section>

<section class="section-card dashboard-low-stock mb-4" aria-labelledby="dashboard-low-stock-title">
    <div class="dashboard-section-heading">
        <div><p class="eyebrow mb-1">Replenishment</p><h2 class="section-title" id="dashboard-low-stock-title">Low-stock products</h2></div>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(app_url('products')) ?>">View products</a>
    </div>
    <?php if ($lowStockProducts === []): ?>
        <div class="dashboard-empty-state dashboard-empty-state--compact" role="status">
            <span class="dashboard-empty-icon" aria-hidden="true">✓</span>
            <strong>No low-stock products</strong>
            <p>Active products at or below their reorder level will be listed here.</p>
        </div>
    <?php else: ?>
        <div class="dashboard-low-stock-list">
            <?php foreach ($lowStockProducts as $product): ?>
                <a class="dashboard-low-stock-item" href="<?= e(app_url('products?' . http_build_query(['q' => $product['sku']]))) ?>">
                    <span class="dashboard-low-stock-product">
                        <strong><?= e($product['name']) ?></strong>
                        <small><?= e($product['sku']) ?></small>
                    </span>
                    <span class="dashboard-low-stock-quantity">
                        <strong><?= e($product['quantity']) ?></strong>
                        <small>of <?= e($product['reorder_level']) ?> <?= e($product['unit']) ?></small>
                    </span>
                    <span class="dashboard-low-stock-arrow" aria-hidden="true">→</span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="section-card dashboard-transactions">
    <div class="dashboard-section-heading">
        <div><p class="eyebrow mb-1">Latest activity</p><h2 class="section-title">Recent stock transactions</h2></div>
        <a class="btn btn-sm btn-outline-primary" href="<?= e(app_url('transactions')) ?>">View all history</a>
    </div>
    <?php if ($recentTransactions === []): ?>
        <div class="dashboard-empty-state" role="status">
            <span class="dashboard-empty-icon" aria-hidden="true">⇄</span>
            <strong>No stock transactions yet</strong>
            <p>Recorded stock movements and approved adjustments will appear here.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle dashboard-transaction-table">
                <thead><tr><th>Product</th><th>Type</th><th>Change</th><th>Resulting quantity</th><th>Recorded by</th><th>Date</th></tr></thead>
                <tbody>
                <?php foreach ($recentTransactions as $transaction): ?>
                    <?php $type = $transactionTypes[$transaction['transaction_type']] ?? ['label' => 'Unknown', 'class' => 'other']; ?>
                    <tr>
                        <td><strong><?= e($transaction['product_name_snapshot']) ?></strong><small class="d-block text-secondary"><?= e($transaction['product_sku_snapshot']) ?></small></td>
                        <td><span class="dashboard-type-badge dashboard-type-badge--<?= e($type['class']) ?>"><?= e($type['label']) ?></span></td>
                        <td class="<?= (int) $transaction['quantity_change'] > 0 ? 'text-success' : 'text-danger' ?> fw-semibold"><?= (int) $transaction['quantity_change'] > 0 ? '+' : '' ?><?= e($transaction['quantity_change']) ?></td>
                        <td><?= e($transaction['after_quantity']) ?></td>
                        <td><?= e($transaction['performed_by_name']) ?></td>
                        <td class="text-nowrap"><?= e(date('Y-m-d H:i', strtotime($transaction['created_at']))) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
