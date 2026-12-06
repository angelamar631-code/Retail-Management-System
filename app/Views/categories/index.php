<section class="page-heading d-flex flex-wrap justify-content-between align-items-start gap-3 catalog-page-heading">
    <div>
        <p class="eyebrow mb-2">Catalog</p>
        <h1 class="page-title">Categories</h1>
        <p class="page-subtitle">Organize products and control which categories are available for new items.</p>
    </div>
    <?php if ($canManage): ?>
        <a class="btn btn-primary catalog-create-button" href="<?= e(app_url('categories/create')) ?>"><span aria-hidden="true">＋</span>Add category</a>
    <?php endif; ?>
</section>

<section class="section-card catalog-list-card">
    <div class="catalog-toolbar">
        <form class="catalog-search-form" method="get" action="<?= e(app_url('categories')) ?>">
            <div class="catalog-search-field">
                <label class="form-label" for="category-search">Search categories</label>
                <div class="catalog-search-control">
                    <span class="catalog-search-icon" aria-hidden="true">⌕</span>
                    <input class="form-control" id="category-search" name="q" value="<?= e($search) ?>" maxlength="100" placeholder="Category name">
                </div>
            </div>
            <button class="btn btn-primary catalog-search-button" type="submit"><span aria-hidden="true">⌕</span>Search</button>
            <?php if ($search !== ''): ?>
                <a class="btn btn-outline-secondary catalog-clear-button" href="<?= e(app_url('categories')) ?>">Clear</a>
            <?php endif; ?>
        </form>
        <div class="catalog-result-summary">
            <strong><?= e($total) ?></strong>
            <span><?= $search !== '' ? 'matching categories' : 'categories' ?></span>
        </div>
    </div>

    <div class="table-responsive catalog-table-scroll">
        <table class="table align-middle catalog-table categories-table">
            <thead>
                <tr><th>Category</th><th>Description</th><th class="text-center">Products</th><th>Status</th><?php if ($canManage): ?><th class="text-end">Actions</th><?php endif; ?></tr>
            </thead>
            <tbody>
            <?php foreach ($categories as $category): ?>
                <?php $isActive = (int) $category['is_active'] === 1; ?>
                <tr>
                    <td class="catalog-primary-cell"><strong><?= e($category['name']) ?></strong><small>Product category</small></td>
                    <td class="catalog-description-cell"><?= e($category['description'] ?: 'No description provided') ?></td>
                    <td class="text-center"><span class="catalog-product-count"><strong><?= e($category['product_count']) ?></strong><small><?= (int) $category['product_count'] === 1 ? 'product' : 'products' ?></small></span></td>
                    <td><span class="catalog-status catalog-status--<?= $isActive ? 'active' : 'inactive' ?>"><?= $isActive ? 'Active' : 'Inactive' ?></span></td>
                    <?php if ($canManage): ?>
                        <td class="text-end">
                            <div class="catalog-actions">
                                <a class="btn btn-sm btn-outline-primary catalog-action-button" href="<?= e(app_url('categories/edit?id=' . (int) $category['id'])) ?>"><span aria-hidden="true">✎</span>Edit</a>
                                <form class="catalog-action-form" method="post" action="<?= e(app_url('categories/status')) ?>">
                                    <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
                                    <input type="hidden" name="id" value="<?= e($category['id']) ?>">
                                    <input type="hidden" name="is_active" value="<?= $isActive ? '0' : '1' ?>">
                                    <button class="btn btn-sm btn-outline-secondary catalog-action-button" type="submit"><span aria-hidden="true"><?= $isActive ? '⏸' : '▶' ?></span><?= $isActive ? 'Deactivate' : 'Activate' ?></button>
                                </form>
                            </div>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if ($categories === []): ?>
                <tr><td colspan="<?= $canManage ? '5' : '4' ?>">
                    <div class="catalog-empty-state"><span class="catalog-empty-icon" aria-hidden="true">◫</span><strong><?= $search !== '' ? 'No matching categories' : 'No categories yet' ?></strong><p><?= $search !== '' ? 'Try another category name.' : 'Categories added to the catalog will appear here.' ?></p></div>
                </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="catalog-footer">
        <small>Showing <?= e(count($categories)) ?> of <?= e($total) ?> categories</small>
        <?php if ($pageCount > 1): ?>
            <nav aria-label="Category pages">
                <ul class="pagination pagination-sm catalog-pagination mb-0">
                    <?php for ($page = 1; $page <= $pageCount; $page++): ?>
                        <li class="page-item<?= $page === $currentPage ? ' active' : '' ?>">
                            <a class="page-link" href="<?= e(app_url('categories?' . http_build_query(['q' => $search, 'page' => $page]))) ?>"<?= $page === $currentPage ? ' aria-current="page"' : '' ?>><?= e($page) ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</section>
