<section class="page-heading"><div><p class="eyebrow mb-2">Catalog</p><h1 class="page-title"><?= e($title) ?></h1><p class="page-subtitle">New products start at zero quantity. Inventory must be entered as a stock transaction.</p></div></section>
<section class="section-card">
    <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
    <?php if ($product !== null): ?><div class="alert alert-info">Current quantity: <strong><?= e($product['quantity']) ?> <?= e($product['unit']) ?></strong>. Quantity cannot be edited on this form.</div><?php endif; ?>
    <form method="post" action="<?= e(app_url($product === null ? 'products/create' : 'products/update')) ?>" class="row g-3">
        <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>"><?php if ($product !== null): ?><input type="hidden" name="id" value="<?= e($product['id']) ?>"><?php endif; ?>
        <div class="col-12 col-md-6"><label class="form-label" for="sku">SKU <span class="text-danger">*</span></label><input class="form-control" id="sku" name="sku" maxlength="50" required value="<?= e($input['sku'] ?? '') ?>"></div>
        <div class="col-12 col-md-6"><label class="form-label" for="name">Product name <span class="text-danger">*</span></label><input class="form-control" id="name" name="name" maxlength="150" required value="<?= e($input['name'] ?? '') ?>"></div>
        <div class="col-12 col-md-6">
            <label class="form-label" for="category_id">Category <span class="text-danger">*</span></label>
            <select class="form-select" id="category_id" name="category_id" required><option value="">Select category</option>
                <?php foreach ($categories as $category): ?><option value="<?= e($category['id']) ?>" <?= (string) ($input['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?><?= (int) $category['is_active'] !== 1 ? ' (inactive)' : '' ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label" for="supplier_id">Supplier</label>
            <select class="form-select" id="supplier_id" name="supplier_id"><option value="">No supplier</option>
                <?php foreach ($suppliers as $supplier): ?><option value="<?= e($supplier['id']) ?>" <?= (string) ($input['supplier_id'] ?? '') === (string) $supplier['id'] ? 'selected' : '' ?>><?= e($supplier['name']) ?><?= (int) $supplier['is_active'] !== 1 ? ' (inactive)' : '' ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-md-4"><label class="form-label" for="unit">Unit <span class="text-danger">*</span></label><input class="form-control" id="unit" name="unit" maxlength="30" required placeholder="each, box, kg" value="<?= e($input['unit'] ?? '') ?>"></div>
        <div class="col-12 col-md-4"><label class="form-label" for="selling_price">Unit price <span class="text-danger">*</span></label><input class="form-control" id="selling_price" name="selling_price" type="number" min="0" step="0.01" required value="<?= e($input['selling_price'] ?? '') ?>"></div>
        <div class="col-12 col-md-4"><label class="form-label" for="cost_price">Cost price</label><input class="form-control" id="cost_price" name="cost_price" type="number" min="0" step="0.01" value="<?= e($input['cost_price'] ?? '0.00') ?>"></div>
        <div class="col-12 col-md-4"><label class="form-label" for="reorder_level">Minimum stock level</label><input class="form-control" id="reorder_level" name="reorder_level" type="number" min="0" step="1" value="<?= e($input['reorder_level'] ?? '0') ?>"></div>
        <div class="col-12"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="3" maxlength="5000"><?= e($input['description'] ?? '') ?></textarea></div>
        <div class="col-12 d-flex gap-2"><button class="btn btn-primary" type="submit"><?= $product === null ? 'Create product' : 'Save changes' ?></button><a class="btn btn-outline-secondary" href="<?= e(app_url('products')) ?>">Cancel</a></div>
    </form>
</section>
