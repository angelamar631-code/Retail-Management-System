<section class="empty-state">
    <span class="empty-state-code">419</span>
    <h1 class="page-title">Request could not be verified</h1>
    <p class="page-subtitle"><?= e($message ?? 'Reload the page and submit the form again.') ?></p>
    <a class="btn btn-primary mt-3" href="<?= e(app_url('login')) ?>">Continue</a>
</section>
