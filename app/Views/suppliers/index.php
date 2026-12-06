<section class="page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><p class="eyebrow mb-2">Directory</p><h1 class="page-title">Suppliers</h1><p class="page-subtitle">Maintain supplier contacts. Existing stock history remains available when a supplier is deactivated.</p></div>
    <?php if ($canManage): ?><a class="btn btn-primary" href="<?= e(app_url('suppliers/create')) ?>">Add supplier</a><?php endif; ?>
</section>
<section class="section-card">
    <form class="row g-2 align-items-end mb-3" method="get" action="<?= e(app_url('suppliers')) ?>">
        <div class="col-sm-8 col-lg-5"><label class="form-label" for="supplier-search">Search suppliers</label><input class="form-control" id="supplier-search" name="q" value="<?= e($search) ?>"></div>
        <div class="col-auto"><button class="btn btn-outline-primary" type="submit">Search</button></div>
        <?php if ($search !== ''): ?><div class="col-auto"><a class="btn btn-link" href="<?= e(app_url('suppliers')) ?>">Clear</a></div><?php endif; ?>
    </form>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Supplier</th><th>Contact person</th><th>Phone</th><th>Email</th><th>Products</th><th>Status</th><?php if ($canManage): ?><th class="text-end">Actions</th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($suppliers as $supplier): ?>
                <tr>
                    <td class="fw-semibold"><?= e($supplier['name']) ?></td><td><?= e($supplier['contact_person'] ?: '—') ?></td>
                    <td><?= e($supplier['phone'] ?: '—') ?></td><td><?= e($supplier['email'] ?: '—') ?></td><td><?= e($supplier['product_count']) ?></td>
                    <td><span class="badge text-bg-<?= (int) $supplier['is_active'] === 1 ? 'success' : 'secondary' ?>"><?= (int) $supplier['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                    <?php if ($canManage): ?><td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="<?= e(app_url('suppliers/edit?id=' . (int) $supplier['id'])) ?>">Edit</a>
                        <form class="d-inline" method="post" action="<?= e(app_url('suppliers/status')) ?>">
                            <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>"><input type="hidden" name="id" value="<?= e($supplier['id']) ?>">
                            <input type="hidden" name="is_active" value="<?= (int) $supplier['is_active'] === 1 ? '0' : '1' ?>">
                            <button class="btn btn-sm btn-outline-secondary" type="submit"><?= (int) $supplier['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                        </form>
                    </td><?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if ($suppliers === []): ?><tr><td colspan="<?= $canManage ? '7' : '6' ?>" class="text-center text-secondary py-4">No suppliers found.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-secondary"><?= e($total) ?> suppliers</small>
        <?php if ($pageCount > 1): ?><nav aria-label="Supplier pages"><ul class="pagination pagination-sm mb-0"><?php for ($page = 1; $page <= $pageCount; $page++): ?><li class="page-item<?= $page === $currentPage ? ' active' : '' ?>"><a class="page-link" href="<?= e(app_url('suppliers?' . http_build_query(['q' => $search, 'page' => $page]))) ?>"><?= e($page) ?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
    </div>
</section>
