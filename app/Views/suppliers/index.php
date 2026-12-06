<section class="page-heading d-flex flex-wrap justify-content-between align-items-start gap-3 catalog-page-heading">
    <div>
        <p class="eyebrow mb-2">Directory</p>
        <h1 class="page-title">Suppliers</h1>
        <p class="page-subtitle">Keep supplier contacts accessible. Stock history remains available when a supplier is deactivated.</p>
    </div>
    <?php if ($canManage): ?>
        <a class="btn btn-primary catalog-create-button" href="<?= e(app_url('suppliers/create')) ?>"><span aria-hidden="true">＋</span>Add supplier</a>
    <?php endif; ?>
</section>

<section class="section-card catalog-list-card">
    <div class="catalog-toolbar">
        <form class="catalog-search-form" method="get" action="<?= e(app_url('suppliers')) ?>">
            <div class="catalog-search-field">
                <label class="form-label" for="supplier-search">Search suppliers</label>
                <div class="catalog-search-control">
                    <span class="catalog-search-icon" aria-hidden="true">⌕</span>
                    <input class="form-control" id="supplier-search" name="q" value="<?= e($search) ?>" placeholder="Name, contact, email, phone">
                </div>
            </div>
            <button class="btn btn-primary catalog-search-button" type="submit"><span aria-hidden="true">⌕</span>Search</button>
            <?php if ($search !== ''): ?>
                <a class="btn btn-outline-secondary catalog-clear-button" href="<?= e(app_url('suppliers')) ?>">Clear</a>
            <?php endif; ?>
        </form>
        <div class="catalog-result-summary">
            <strong><?= e($total) ?></strong>
            <span><?= $search !== '' ? 'matching suppliers' : 'suppliers' ?></span>
        </div>
    </div>

    <div class="table-responsive catalog-table-scroll">
        <table class="table align-middle catalog-table suppliers-table">
            <thead>
                <tr><th>Supplier</th><th>Contact details</th><th class="text-center">Products</th><th>Status</th><?php if ($canManage): ?><th class="text-end">Actions</th><?php endif; ?></tr>
            </thead>
            <tbody>
            <?php foreach ($suppliers as $supplier): ?>
                <?php $isActive = (int) $supplier['is_active'] === 1; ?>
                <tr>
                    <td class="catalog-primary-cell"><strong><?= e($supplier['name']) ?></strong><small>Supplier record</small></td>
                    <td class="supplier-contact-cell">
                        <?php if ($supplier['contact_person']): ?><strong><?= e($supplier['contact_person']) ?></strong><?php endif; ?>
                        <div class="supplier-contact-items">
                            <?php if ($supplier['email']): ?><a href="mailto:<?= e($supplier['email']) ?>"><span aria-hidden="true">✉</span><?= e($supplier['email']) ?></a><?php endif; ?>
                            <?php if ($supplier['phone']): ?><a href="tel:<?= e($supplier['phone']) ?>"><span aria-hidden="true">☎</span><?= e($supplier['phone']) ?></a><?php endif; ?>
                            <?php if ($supplier['address']): ?><span><span aria-hidden="true">⌖</span><?= e($supplier['address']) ?></span><?php endif; ?>
                            <?php if (!$supplier['contact_person'] && !$supplier['email'] && !$supplier['phone'] && !$supplier['address']): ?><span class="catalog-cell-note">No contact details provided</span><?php endif; ?>
                        </div>
                    </td>
                    <td class="text-center"><span class="catalog-product-count"><strong><?= e($supplier['product_count']) ?></strong><small><?= (int) $supplier['product_count'] === 1 ? 'product' : 'products' ?></small></span></td>
                    <td><span class="catalog-status catalog-status--<?= $isActive ? 'active' : 'inactive' ?>"><?= $isActive ? 'Active' : 'Inactive' ?></span></td>
                    <?php if ($canManage): ?>
                        <td class="text-end">
                            <div class="catalog-actions">
                                <a class="btn btn-sm btn-outline-primary catalog-action-button" href="<?= e(app_url('suppliers/edit?id=' . (int) $supplier['id'])) ?>"><span aria-hidden="true">✎</span>Edit</a>
                                <form class="catalog-action-form" method="post" action="<?= e(app_url('suppliers/status')) ?>">
                                    <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
                                    <input type="hidden" name="id" value="<?= e($supplier['id']) ?>">
                                    <input type="hidden" name="is_active" value="<?= $isActive ? '0' : '1' ?>">
                                    <button class="btn btn-sm btn-outline-secondary catalog-action-button" type="submit"><span aria-hidden="true"><?= $isActive ? '⏸' : '▶' ?></span><?= $isActive ? 'Deactivate' : 'Activate' ?></button>
                                </form>
                            </div>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if ($suppliers === []): ?>
                <tr><td colspan="<?= $canManage ? '5' : '4' ?>">
                    <div class="catalog-empty-state"><span class="catalog-empty-icon" aria-hidden="true">♧</span><strong><?= $search !== '' ? 'No matching suppliers' : 'No suppliers yet' ?></strong><p><?= $search !== '' ? 'Try another supplier name or contact detail.' : 'Supplier records will appear here when added.' ?></p></div>
                </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="catalog-footer">
        <small>Showing <?= e(count($suppliers)) ?> of <?= e($total) ?> suppliers</small>
        <?php if ($pageCount > 1): ?>
            <nav aria-label="Supplier pages">
                <ul class="pagination pagination-sm catalog-pagination mb-0">
                    <?php for ($page = 1; $page <= $pageCount; $page++): ?>
                        <li class="page-item<?= $page === $currentPage ? ' active' : '' ?>">
                            <a class="page-link" href="<?= e(app_url('suppliers?' . http_build_query(['q' => $search, 'page' => $page]))) ?>"<?= $page === $currentPage ? ' aria-current="page"' : '' ?>><?= e($page) ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</section>
