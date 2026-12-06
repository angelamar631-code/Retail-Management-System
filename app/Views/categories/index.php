<section class="page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div>
        <p class="eyebrow mb-2">Catalog</p>
        <h1 class="page-title">Categories</h1>
        <p class="page-subtitle">Organize products and control which categories are available for new items.</p>
    </div>
    <?php if ($canManage): ?>
        <a class="btn btn-primary" href="<?= e(app_url('categories/create')) ?>">Add category</a>
    <?php endif; ?>
</section>

<section class="section-card">
    <form class="row g-2 align-items-end mb-3" method="get" action="<?= e(app_url('categories')) ?>">
        <div class="col-sm-8 col-lg-5">
            <label class="form-label" for="category-search">Search categories</label>
            <input class="form-control" id="category-search" name="q" value="<?= e($search) ?>" maxlength="100">
        </div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
        <?php if ($search !== ''): ?><div class="col-auto"><a class="btn btn-link" href="<?= e(app_url('categories')) ?>">Clear</a></div><?php endif; ?>
    </form>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Category</th><th>Description</th><th>Products</th><th>Status</th><?php if ($canManage): ?><th class="text-end">Actions</th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($categories as $category): ?>
                <tr>
                    <td class="fw-semibold"><?= e($category['name']) ?></td>
                    <td><?= e($category['description'] ?: '—') ?></td>
                    <td><?= e($category['product_count']) ?></td>
                    <td><span class="badge text-bg-<?= (int) $category['is_active'] === 1 ? 'success' : 'secondary' ?>"><?= (int) $category['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                    <?php if ($canManage): ?>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="<?= e(app_url('categories/edit?id=' . (int) $category['id'])) ?>">Edit</a>
                            <form class="d-inline" method="post" action="<?= e(app_url('categories/status')) ?>">
                                <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
                                <input type="hidden" name="id" value="<?= e($category['id']) ?>">
                                <input type="hidden" name="is_active" value="<?= (int) $category['is_active'] === 1 ? '0' : '1' ?>">
                                <button class="btn btn-sm btn-outline-secondary" type="submit"><?= (int) $category['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                            </form>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if ($categories === []): ?><tr><td colspan="<?= $canManage ? '5' : '4' ?>" class="text-center text-secondary py-4">No categories found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-secondary"><?= e($total) ?> categories</small>
        <?php if ($pageCount > 1): ?>
            <nav aria-label="Category pages"><ul class="pagination pagination-sm mb-0">
                <?php for ($page = 1; $page <= $pageCount; $page++): ?>
                    <li class="page-item<?= $page === $currentPage ? ' active' : '' ?>">
                        <a class="page-link" href="<?= e(app_url('categories?' . http_build_query(['q' => $search, 'page' => $page]))) ?>"><?= e($page) ?></a>
                    </li>
                <?php endfor; ?>
            </ul></nav>
        <?php endif; ?>
    </div>
</section>
