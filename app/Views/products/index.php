<section class="page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><p class="eyebrow mb-2">Catalog</p><h1 class="page-title">Products</h1><p class="page-subtitle">Product details are separate from inventory quantities; all stock changes use Stock In or Stock Out.</p></div>
    <?php if ($canManage): ?><a class="btn btn-primary" href="<?= e(app_url('products/create')) ?>">Add product</a><?php endif; ?>
</section>
<section class="section-card">
    <form class="row g-2 align-items-end mb-3" method="get" action="<?= e(app_url('products')) ?>">
        <div class="col-sm-8 col-lg-5"><label class="form-label" for="product-search">Search products</label><input class="form-control" id="product-search" name="q" value="<?= e($search) ?>" placeholder="SKU, name, category, supplier"></div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
        <?php if ($search !== ''): ?><div class="col-auto"><a class="btn btn-link" href="<?= e(app_url('products')) ?>">Clear</a></div><?php endif; ?>
    </form>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Product</th><th>Category</th><th>Supplier</th><th>Unit price</th><th>Quantity</th><th>Minimum</th><th>Status</th><?php if ($canManage): ?><th class="text-end">Actions</th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($products as $product): ?>
                <?php $lowStock = (int) $product['quantity'] > 0 && (int) $product['quantity'] <= (int) $product['reorder_level']; ?>
                <tr>
                    <td><strong><?= e($product['name']) ?></strong><small class="d-block text-secondary"><?= e($product['sku']) ?> · <?= e($product['unit']) ?></small></td>
                    <td><?= e($product['category_name']) ?></td><td><?= e($product['supplier_name'] ?: '—') ?></td>
                    <td><?= e(number_format((float) $product['selling_price'], 2)) ?></td>
                    <td><span class="<?= $lowStock ? 'text-warning fw-semibold' : '' ?>"><?= e($product['quantity']) ?></span></td>
                    <td><?= e($product['reorder_level']) ?></td>
                    <td><span class="badge text-bg-<?= (int) $product['is_active'] === 1 ? 'success' : 'secondary' ?>"><?= (int) $product['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                    <?php if ($canManage): ?><td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="<?= e(app_url('products/edit?id=' . (int) $product['id'])) ?>">Edit</a>
                        <form class="d-inline" method="post" action="<?= e(app_url('products/status')) ?>">
                            <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>"><input type="hidden" name="id" value="<?= e($product['id']) ?>">
                            <input type="hidden" name="is_active" value="<?= (int) $product['is_active'] === 1 ? '0' : '1' ?>">
                            <button class="btn btn-sm btn-outline-secondary" type="submit"><?= (int) $product['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                        </form>
                    </td><?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if ($products === []): ?><tr><td colspan="<?= $canManage ? '8' : '7' ?>" class="text-center text-secondary py-4">No products found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-secondary"><?= e($total) ?> products</small>
        <?php if ($pageCount > 1): ?><nav aria-label="Product pages"><ul class="pagination pagination-sm mb-0"><?php for ($page = 1; $page <= $pageCount; $page++): ?><li class="page-item<?= $page === $currentPage ? ' active' : '' ?>"><a class="page-link" href="<?= e(app_url('products?' . http_build_query(['q' => $search, 'page' => $page]))) ?>"><?= e($page) ?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
    </div>
</section>
