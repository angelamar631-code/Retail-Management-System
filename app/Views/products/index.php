<section class="page-heading d-flex flex-wrap justify-content-between align-items-start gap-3 catalog-page-heading">
    <div>
        <p class="eyebrow mb-2">Catalog</p>
        <h1 class="page-title">Products</h1>
        <p class="page-subtitle">Manage product details separately from stock. Inventory changes are recorded through Stock In or Stock Out.</p>
    </div>
    <?php if ($canManage): ?>
        <a class="btn btn-primary catalog-create-button" href="<?= e(app_url('products/create')) ?>"><span aria-hidden="true">＋</span>Add product</a>
    <?php endif; ?>
</section>

<section class="section-card catalog-list-card">
    <div class="catalog-toolbar">
        <form class="catalog-search-form" method="get" action="<?= e(app_url('products')) ?>">
            <div class="catalog-search-field">
                <label class="form-label" for="product-search">Search products</label>
                <div class="catalog-search-control">
                    <span class="catalog-search-icon" aria-hidden="true">⌕</span>
                    <input class="form-control" id="product-search" name="q" value="<?= e($search) ?>" placeholder="SKU, name, category, supplier">
                </div>
            </div>
            <button class="btn btn-primary catalog-search-button" type="submit"><span aria-hidden="true">⌕</span>Search</button>
            <?php if ($search !== ''): ?>
                <a class="btn btn-outline-secondary catalog-clear-button" href="<?= e(app_url('products')) ?>">Clear</a>
            <?php endif; ?>
        </form>
        <div class="catalog-result-summary">
            <strong><?= e($total) ?></strong>
            <span><?= $search !== '' ? 'matching products' : 'products in catalog' ?></span>
        </div>
    </div>

    <div class="table-responsive catalog-table-scroll">
        <table class="table align-middle catalog-table products-table">
            <thead>
                <tr><th>Product</th><th>Category</th><th>Supplier</th><th class="text-end">Unit price</th><th>Available stock</th><th>Reorder level</th><th>Status</th><?php if ($canManage): ?><th class="text-end">Actions</th><?php endif; ?></tr>
            </thead>
            <tbody>
            <?php foreach ($products as $product): ?>
                <?php
                $quantity = (int) $product['quantity'];
                $lowStock = $quantity > 0 && $quantity <= (int) $product['reorder_level'];
                $stockState = $quantity === 0 ? 'out-of-stock' : ($lowStock ? 'low-stock' : 'in-stock');
                $stockLabel = $quantity === 0 ? 'Out of stock' : ($lowStock ? 'Low stock' : 'In stock');
                $isActive = (int) $product['is_active'] === 1;
                ?>
                <tr>
                    <td class="catalog-primary-cell">
                        <strong><?= e($product['name']) ?></strong>
                        <small><span>SKU</span><?= e($product['sku']) ?><span class="catalog-meta-separator">·</span><?= e($product['unit']) ?></small>
                    </td>
                    <td><?= e($product['category_name']) ?></td>
                    <td><?= e($product['supplier_name'] ?: '—') ?></td>
                    <td class="text-end"><span class="catalog-money"><?= e(number_format((float) $product['selling_price'], 2)) ?></span></td>
                    <td>
                        <div class="product-stock-summary"><strong><?= e($quantity) ?></strong><span><?= e($product['unit']) ?></span></div>
                        <span class="product-stock-badge product-stock-badge--<?= e($stockState) ?>"><?= e($stockLabel) ?></span>
                    </td>
                    <td><span class="catalog-numeric"><?= e($product['reorder_level']) ?></span><small class="catalog-cell-note"><?= e($product['unit']) ?></small></td>
                    <td><span class="catalog-status catalog-status--<?= $isActive ? 'active' : 'inactive' ?>"><?= $isActive ? 'Active' : 'Inactive' ?></span></td>
                    <?php if ($canManage): ?>
                        <td class="text-end">
                            <div class="catalog-actions">
                                <a class="btn btn-sm btn-outline-primary catalog-action-button" href="<?= e(app_url('products/edit?id=' . (int) $product['id'])) ?>"><span aria-hidden="true">✎</span>Edit</a>
                                <form class="catalog-action-form" method="post" action="<?= e(app_url('products/status')) ?>">
                                    <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
                                    <input type="hidden" name="id" value="<?= e($product['id']) ?>">
                                    <input type="hidden" name="is_active" value="<?= $isActive ? '0' : '1' ?>">
                                    <button class="btn btn-sm btn-outline-secondary catalog-action-button" type="submit"><span aria-hidden="true"><?= $isActive ? '⏸' : '▶' ?></span><?= $isActive ? 'Deactivate' : 'Activate' ?></button>
                                </form>
                            </div>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if ($products === []): ?>
                <tr><td colspan="<?= $canManage ? '8' : '7' ?>">
                    <div class="catalog-empty-state"><span class="catalog-empty-icon" aria-hidden="true">▤</span><strong><?= $search !== '' ? 'No matching products' : 'No products yet' ?></strong><p><?= $search !== '' ? 'Try another SKU, name, category, or supplier.' : 'Products added to the catalog will appear here.' ?></p></div>
                </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="catalog-footer">
        <small>Showing <?= e(count($products)) ?> of <?= e($total) ?> products</small>
        <?php if ($pageCount > 1): ?>
            <nav aria-label="Product pages">
                <ul class="pagination pagination-sm catalog-pagination mb-0">
                    <?php for ($page = 1; $page <= $pageCount; $page++): ?>
                        <li class="page-item<?= $page === $currentPage ? ' active' : '' ?>">
                            <a class="page-link" href="<?= e(app_url('products?' . http_build_query(['q' => $search, 'page' => $page]))) ?>"<?= $page === $currentPage ? ' aria-current="page"' : '' ?>><?= e($page) ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</section>
