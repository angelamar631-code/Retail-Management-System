<section class="page-heading">
    <div>
        <p class="eyebrow mb-2">Administration</p>
        <h1 class="page-title">Edit user</h1>
        <p class="page-subtitle">Update account details or reset this user's password.</p>
    </div>
    <a class="btn btn-outline-secondary" href="<?= e(app_url('users')) ?>">Back to users</a>
</section>

<?php if (isset($formError) && is_string($formError) && $formError !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= e($formError) ?></div>
<?php endif; ?>

<section class="form-section">
    <h2>Account details</h2>
    <form method="post" action="<?= e(app_url('users/update')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label" for="name">Full name</label>
                <input class="form-control" id="name" name="name" maxlength="100" value="<?= e($user['name']) ?>" required>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="email">Email address</label>
                <input class="form-control" id="email" name="email" type="email" maxlength="150"
                       value="<?= e($user['email']) ?>" required>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="role_id">Role</label>
                <select class="form-select" id="role_id" name="role_id" required>
                    <?php foreach ($roles as $role): ?>
                        <option value="<?= (int) $role['id'] ?>"
                            <?= (int) $user['role_id'] === (int) $role['id'] ? 'selected' : '' ?>>
                            <?= e($role['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label">Account status</label>
                <div class="form-control-plaintext">
                    <span class="status-pill <?= (int) $user['is_active'] === 1 ? 'active' : 'inactive' ?>">
                        <?= (int) $user['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                    </span>
                </div>
            </div>
        </div>
        <div class="d-flex justify-content-end gap-2 mt-4">
            <a class="btn btn-light" href="<?= e(app_url('users')) ?>">Cancel</a>
            <button class="btn btn-primary" type="submit">Save changes</button>
        </div>
    </form>
</section>

<section class="form-section">
    <h2>Reset password</h2>
    <p class="section-caption">The password is hashed before storage and is never displayed after saving.</p>
    <form method="post" action="<?= e(app_url('users/password')) ?>">
        <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
        <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label" for="reset-password">New password</label>
                <input class="form-control" id="reset-password" name="password" type="password"
                       minlength="12" maxlength="255" autocomplete="new-password" required>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label" for="password_confirmation">Confirm new password</label>
                <input class="form-control" id="password_confirmation" name="password_confirmation" type="password"
                       minlength="12" maxlength="255" autocomplete="new-password" required>
            </div>
        </div>
        <div class="d-flex justify-content-end mt-4">
            <button class="btn btn-outline-primary" type="submit">Reset password</button>
        </div>
    </form>
</section>
