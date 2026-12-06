<section class="page-heading"><div><p class="eyebrow mb-2">Directory</p><h1 class="page-title"><?= e($title) ?></h1><p class="page-subtitle">Supplier details are optional for products and can be changed without removing historical records.</p></div></section>
<section class="section-card">
    <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" action="<?= e(app_url($supplier === null ? 'suppliers/create' : 'suppliers/update')) ?>" class="row g-3">
        <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>"><?php if ($supplier !== null): ?><input type="hidden" name="id" value="<?= e($supplier['id']) ?>"><?php endif; ?>
        <div class="col-12 col-md-6"><label class="form-label" for="name">Supplier name <span class="text-danger">*</span></label><input class="form-control" id="name" name="name" maxlength="150" required value="<?= e($input['name'] ?? '') ?>"></div>
        <div class="col-12 col-md-6"><label class="form-label" for="contact_person">Contact person</label><input class="form-control" id="contact_person" name="contact_person" maxlength="100" value="<?= e($input['contact_person'] ?? '') ?>"></div>
        <div class="col-12 col-md-6"><label class="form-label" for="phone">Phone</label><input class="form-control" id="phone" name="phone" maxlength="30" value="<?= e($input['phone'] ?? '') ?>"></div>
        <div class="col-12 col-md-6"><label class="form-label" for="email">Email</label><input class="form-control" id="email" name="email" type="email" maxlength="150" value="<?= e($input['email'] ?? '') ?>"></div>
        <div class="col-12"><label class="form-label" for="address">Address</label><textarea class="form-control" id="address" name="address" rows="3" maxlength="255"><?= e($input['address'] ?? '') ?></textarea></div>
        <div class="col-12 d-flex gap-2"><button class="btn btn-primary" type="submit"><?= $supplier === null ? 'Create supplier' : 'Save changes' ?></button><a class="btn btn-outline-secondary" href="<?= e(app_url('suppliers')) ?>">Cancel</a></div>
    </form>
</section>
