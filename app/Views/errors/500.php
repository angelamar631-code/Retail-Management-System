<section class="empty-state">
    <span class="empty-state-code">500</span>
    <h1 class="page-title">Something went wrong</h1>
    <p class="page-subtitle">The request could not be completed. Check the application log for details.</p>
    <?php if (isset($debugMessage) && is_string($debugMessage) && $debugMessage !== ''): ?>
        <pre class="debug-message"><?= e($debugMessage) ?></pre>
    <?php endif; ?>
</section>
