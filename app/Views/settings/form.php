<section class="page-heading"><div><p class="eyebrow mb-2">Administration</p><h1 class="page-title"><?= e($title) ?></h1><p class="page-subtitle">Setting keys are stable once created. Do not store credentials or secrets here.</p></div></section>
<section class="section-card p-3 p-md-4">
    <?php foreach ($errors as $error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" action="<?= e(app_url($setting === null ? 'settings/create' : 'settings/update')) ?>" class="row g-3">
        <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
        <?php if ($setting !== null): ?><input type="hidden" name="id" value="<?= e($setting['id']) ?>"><?php endif; ?>
        <div class="col-12 col-lg-6"><label class="form-label" for="setting_key">Setting key <span class="text-danger">*</span></label><input class="form-control" id="setting_key" name="setting_key" maxlength="100" required pattern="[a-z][a-z0-9._-]*" value="<?= e($input['setting_key'] ?? '') ?>" <?= $setting !== null ? 'readonly' : '' ?>></div>
        <div class="col-12 col-md-6 col-lg-3"><label class="form-label" for="setting_type">Type <span class="text-danger">*</span></label><select class="form-select" id="setting_type" name="setting_type" required><?php foreach (['string','integer','boolean','json'] as $type): ?><option value="<?= e($type) ?>" <?= ($input['setting_type'] ?? 'string') === $type ? 'selected' : '' ?>><?= e(ucfirst($type)) ?></option><?php endforeach; ?></select></div>
        <div class="col-12"><label class="form-label" for="setting_value">Value <span class="text-danger">*</span></label><textarea class="form-control font-monospace" id="setting_value" name="setting_value" rows="5" maxlength="10000" required><?= e($input['setting_value'] ?? '') ?></textarea><div class="form-text">Secrets such as passwords, tokens, and API keys must remain in environment variables.</div></div>
        <div class="col-12 d-flex gap-2"><button class="btn btn-primary" type="submit"><?= $setting === null ? 'Create setting' : 'Save setting' ?></button><a class="btn btn-outline-secondary" href="<?= e(app_url('settings')) ?>">Cancel</a></div>
    </form>
</section>
