<section class="page-heading">
    <div><p class="eyebrow mb-2">Catalog</p><h1 class="page-title"><?= e($title) ?></h1><p class="page-subtitle">Category names are unique and categories are deactivated rather than deleted.</p></div>
</section>
<section class="section-card">
    <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" action="<?= e(app_url($category === null ? 'categories/create' : 'categories/update')) ?>" class="row g-3">
        <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
        <?php if ($category !== null): ?><input type="hidden" name="id" value="<?= e($category['id']) ?>"><?php endif; ?>
        <div class="col-12 col-lg-7">
            <label class="form-label" for="name">Category name <span class="text-danger">*</span></label>
            <input class="form-control" id="name" name="name" maxlength="100" required value="<?= e($input['name'] ?? '') ?>">
        </div>
        <div class="col-12 col-lg-7">
            <label class="form-label" for="description">Description</label>
            <textarea class="form-control" id="description" name="description" rows="3" maxlength="255"><?= e($input['description'] ?? '') ?></textarea>
        </div>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary" type="submit"><?= $category === null ? 'Create category' : 'Save changes' ?></button>
            <a class="btn btn-outline-secondary" href="<?= e(app_url('categories')) ?>">Cancel</a>
        </div>
    </form>
</section>
