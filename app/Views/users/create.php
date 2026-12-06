<section class="page-heading">
    <div>
        <p class="eyebrow mb-2">Administration</p>
        <h1 class="page-title">Create user</h1>
        <p class="page-subtitle">New users receive access according to their assigned role.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= e(app_url('users')) ?>">Back to users</a>
</section>

<section class="form-section">
    <h2>Account details</h2>
    <?php if (isset($formError) && is_string($formError) && $formError !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= e($formError) ?></div>
    <?php endif; ?>
    <form method="post" action="<?= e(app_url('users/create')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label" for="name">Full name</label>
                <input class="form-control" id="name" name="name" maxlength="100"
                       value="<?= e($formData['name'] ?? '') ?>" required>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="email">Email address</label>
                <input class="form-control" id="email" name="email" type="email" maxlength="150"
                       value="<?= e($formData['email'] ?? '') ?>" required>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="role_id">Role</label>
                <select class="form-select" id="role_id" name="role_id" required>
                    <option value="">Choose a role</option>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= (int) $role['id'] ?>"
                            <?= (string) ($formData['role_id'] ?? '') === (string) $role['id'] ? 'selected' : '' ?>>
                            <?= e($role['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="password">Temporary password</label>
                <input class="form-control" id="password" name="password" type="password"
                       minlength="12" maxlength="255" autocomplete="new-password" required>
                <div class="form-text">At least 12 characters. Share it securely and have the user change it.</div>
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-4">
            <a class="btn btn-light" href="<?= e(app_url('users')) ?>">Cancel</a>
            <button class="btn btn-primary" type="submit">Create account</button>
        </div>
    </form>
</section>
