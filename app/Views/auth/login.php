<section class="auth-card">
    <div class="brand-mark" aria-hidden="true">R</div>
    <p class="eyebrow mb-2">Retail operations</p>
    <h1>Sign in to your account</h1>
    <p class="page-subtitle mb-4">Use the account provided by your system administrator.</p>

    <?php if (isset($formError) && is_string($formError) && $formError !== ''): ?>
        <div class="alert alert-danger" role="alert"><?= e($formError) ?></div>
    <?php endif; ?>

    <form method="post" action="<?= e(app_url('login')) ?>" autocomplete="on">
        <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
        <div class="mb-3">
            <label class="form-label" for="email">Email address</label>
            <input class="form-control" id="email" name="email" type="email" maxlength="150"
                   value="<?= e($email ?? '') ?>" autocomplete="username" required autofocus>
        </div>
        <div class="mb-4">
            <label class="form-label" for="password">Password</label>
            <input class="form-control" id="password" name="password" type="password"
                   autocomplete="current-password" required>
        </div>
        <button class="btn btn-primary w-100 py-2" type="submit">Sign in</button>
    </form>
    <p class="text-secondary small mt-3 mb-0">For account assistance, contact an Administrator.</p>
</section>
