<section class="page-heading"><div><p class="eyebrow mb-2">Inventory movement</p><h1 class="page-title">Stock Out</h1><p class="page-subtitle">Release goods while preventing inventory from falling below zero.</p></div></section>
<section class="section-card">
    <?php if ($products === []): ?>
        <div class="alert alert-info mb-0">There are no active products available for stock-out.</div>
    <?php else: ?>
        <form method="post" action="<?= e(app_url('inventory/stock-out')) ?>" class="row g-3">
            <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
            <div class="col-12 col-lg-8">
                <label class="form-label" for="product_id">Product <span class="text-danger">*</span></label>
                <select class="form-select" id="product_id" name="product_id" required>
                    <option value="">Select product</option>
                    <?php foreach ($products as $product): ?><option value="<?= e($product['id']) ?>"><?= e($product['sku']) ?> — <?= e($product['name']) ?> (available: <?= e($product['quantity']) ?> <?= e($product['unit']) ?>)</option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-6 col-lg-4"><label class="form-label" for="quantity">Quantity released <span class="text-danger">*</span></label><input class="form-control" id="quantity" name="quantity" type="number" min="1" step="1" required></div>
            <div class="col-12"><label class="form-label" for="reason">Reason <span class="text-danger">*</span></label><textarea class="form-control" id="reason" name="reason" rows="3" maxlength="255" required></textarea><div class="form-text">For example: customer sale, damaged goods, or internal use.</div></div>
            <div class="col-12 d-flex gap-2"><button class="btn btn-primary" type="submit">Record stock out</button><a class="btn btn-outline-secondary" href="<?= e(app_url('transactions')) ?>">Cancel</a></div>
        </form>
    <?php endif; ?>
</section>
