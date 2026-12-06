<section class="page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><p class="eyebrow mb-2">Inventory control</p><h1 class="page-title">Adjustment requests</h1><p class="page-subtitle">Adjustments use a target quantity and are recalculated against stock at approval time.</p></div>
    <a class="btn btn-primary" href="<?= e(app_url('adjustments/create')) ?>">Request adjustment</a>
</section>
<section class="section-card">
    <form class="row g-2 align-items-end mb-3" method="get" action="<?= e(app_url('adjustments')) ?>">
        <div class="col-12 col-md-6"><label class="form-label" for="adjustment-search">Search</label><input class="form-control" id="adjustment-search" name="q" value="<?= e($search) ?>" placeholder="Product, SKU, requester, or reason"></div>
        <div class="col-8 col-md-3"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><option value="">All statuses</option><?php foreach (['pending', 'approved', 'rejected'] as $option): ?><option value="<?= e($option) ?>" <?= $status === $option ? 'selected' : '' ?>><?= e(ucfirst($option)) ?></option><?php endforeach; ?></select></div>
        <div class="col-4 col-md-2"><button class="btn btn-outline-primary w-100" type="submit">Filter</button></div>
    </form>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Product</th><th>Requested by</th><th>Current</th><th>Target</th><th>Reason</th><th>Status</th><th>Review</th><?php if ($canReview): ?><th>Action</th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($requests as $request): ?>
                <tr>
                    <td><strong><?= e($request['product_name']) ?></strong><small class="d-block text-secondary"><?= e($request['sku']) ?><?= (int) $request['product_active'] !== 1 ? ' · inactive' : '' ?></small></td>
                    <td><?= e($request['requester_name']) ?><?php if ((int) $request['requested_by_user_id'] === $actorId): ?><small class="d-block text-secondary">Your request</small><?php endif; ?></td>
                    <td><?= e($request['current_quantity']) ?></td><td class="fw-semibold"><?= e($request['target_quantity']) ?></td>
                    <td><?= e($request['reason']) ?></td>
                    <td><span class="badge text-bg-<?= $request['status'] === 'pending' ? 'warning' : ($request['status'] === 'approved' ? 'success' : 'secondary') ?>"><?= e(ucfirst($request['status'])) ?></span></td>
                    <td><?php if ($request['reviewed_by_user_id'] !== null): ?><small><?= e($request['reviewer_name']) ?><br><?= e($request['review_notes'] ?: 'No notes') ?></small><?php else: ?><span class="text-secondary">Awaiting review</span><?php endif; ?></td>
                    <?php if ($canReview): ?>
                        <td class="text-nowrap">
                            <?php if ($request['status'] === 'pending' && (int) $request['requested_by_user_id'] !== $actorId): ?>
                                <?php if ((int) $request['product_active'] === 1): ?>
                                    <form method="post" action="<?= e(app_url('adjustments/approve')) ?>" class="mb-2">
                                        <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>"><input type="hidden" name="id" value="<?= e($request['id']) ?>">
                                        <input class="form-control form-control-sm mb-1" name="review_notes" maxlength="255" placeholder="Optional approval note" aria-label="Optional approval note">
                                        <button class="btn btn-sm btn-success w-100" type="submit">Approve</button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="<?= e(app_url('adjustments/reject')) ?>">
                                    <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>"><input type="hidden" name="id" value="<?= e($request['id']) ?>">
                                    <input class="form-control form-control-sm mb-1" name="review_notes" maxlength="255" required placeholder="Rejection explanation" aria-label="Rejection explanation">
                                    <button class="btn btn-sm btn-outline-danger w-100" type="submit">Reject</button>
                                </form>
                            <?php elseif ($request['status'] === 'pending'): ?>
                                <small class="text-secondary">A different Manager or Administrator must review.</small>
                            <?php else: ?><span class="text-secondary">—</span><?php endif; ?>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if ($requests === []): ?><tr><td colspan="<?= $canReview ? '8' : '7' ?>" class="text-center text-secondary py-4">No adjustment requests match these filters.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-secondary"><?= e($total) ?> requests</small>
        <?php if ($pageCount > 1): ?><nav aria-label="Adjustment request pages"><ul class="pagination pagination-sm mb-0"><?php for ($page = 1; $page <= $pageCount; $page++): ?><li class="page-item<?= $page === $currentPage ? ' active' : '' ?>"><a class="page-link" href="<?= e(app_url('adjustments?' . http_build_query(['q' => $search, 'status' => $status, 'page' => $page]))) ?>"><?= e($page) ?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
    </div>
</section>
