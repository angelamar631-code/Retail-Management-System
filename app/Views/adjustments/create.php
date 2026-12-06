<section class="page-heading"><div><p class="eyebrow mb-2">Inventory control</p><h1 class="page-title">Request stock adjustment</h1><p class="page-subtitle">Submit a target quantity and reason. A Manager or Administrator must review it.</p></div></section>
<section class="section-card p-3 p-md-4">
    <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
    <?php if ($products === []): ?>
        <div class="alert alert-info mb-0">No active products are available for adjustment requests.</div>
    <?php else: ?>
        <form method="post" action="<?= e(app_url('adjustments/create')) ?>" class="row g-3">
            <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
            <div class="col-12 col-lg-8"><label class="form-label" for="product_id">Product <span class="text-danger">*</span></label><select class="form-select" id="product_id" name="product_id" required><option value="">Select product</option><?php foreach ($products as $product): ?><option value="<?= e($product['id']) ?>"><?= e($product['sku']) ?> — <?= e($product['name']) ?> (current: <?= e($product['quantity']) ?> <?= e($product['unit']) ?>)</option><?php endforeach; ?></select></div>
            <div class="col-12 col-md-6 col-lg-4"><label class="form-label" for="target_quantity">Target quantity <span class="text-danger">*</span></label><input class="form-control" id="target_quantity" name="target_quantity" type="number" min="0" step="1" required></div>
            <div class="col-12"><label class="form-label" for="reason">Reason <span class="text-danger">*</span></label><textarea class="form-control" id="reason" name="reason" rows="3" maxlength="255" required></textarea></div>
            <div class="col-12 d-flex gap-2"><button class="btn btn-primary" type="submit">Submit request</button><a class="btn btn-outline-secondary" href="<?= e(app_url('adjustments')) ?>">Cancel</a></div>
        </form>
    <?php endif; ?>
</section>
