<section class="page-heading">
    <div>
        <p class="eyebrow mb-2">Overview</p>
        <h1 class="page-title">Welcome to your inventory workspace</h1>
        <p class="page-subtitle">Your account is authenticated and access is controlled by its assigned role.</p>
    </div>
    <span class="environment-badge"><span class="status-dot" aria-hidden="true"></span> Secure session</span>
</section>

<section class="row g-3 mb-4" aria-label="Foundation status">
    <div class="col-12 col-xl-8">
        <article class="welcome-card h-100">
            <div class="welcome-card-content">
                <span class="welcome-icon" aria-hidden="true">✦</span>
                <div>
                    <p class="eyebrow eyebrow-light mb-2">Welcome back</p>
                    <h2 class="welcome-title">Your inventory workspace is protected.</h2>
                    <p class="welcome-copy">Your account status and role are checked on protected requests. Inventory operations will be added in the next development phase.</p>
                </div>
            </div>
        </article>
    </div>
    <div class="col-12 col-xl-4">
        <article class="setup-card h-100">
            <div class="setup-card-top">
                <span class="setup-icon" aria-hidden="true">♙</span>
                <span class="setup-label">Access level</span>
            </div>
            <h2 class="setup-title"><?= e($_SESSION['auth_user']['role'] ?? 'Authenticated user') ?></h2>
            <p class="setup-copy">Access to administration tools and future inventory modules depends on your assigned role.</p>
            <div class="setup-note">Inactive accounts are denied access on every protected request.</div>
        </article>
    </div>
</section>

<section class="section-card">
    <div class="section-card-header">
        <div>
            <p class="eyebrow mb-1">Access and account security</p>
            <h2 class="section-title">Authentication controls are active</h2>
        </div>
        <span class="badge rounded-pill text-bg-light border">Phase 5</span>
    </div>
    <div class="foundation-grid">
        <div class="foundation-item">
            <span class="foundation-check" aria-hidden="true">✓</span>
            <div><strong>Session authentication</strong><span>Session ID is regenerated after sign-in</span></div>
        </div>
        <div class="foundation-item">
            <span class="foundation-check" aria-hidden="true">✓</span>
            <div><strong>Role-based authorization</strong><span>Server-side role checks protect internal routes</span></div>
        </div>
        <div class="foundation-item">
            <span class="foundation-check" aria-hidden="true">✓</span>
            <div><strong>Account controls</strong><span>Inactive accounts and expired sessions are blocked</span></div>
        </div>
        <div class="foundation-item">
            <span class="foundation-pending" aria-hidden="true">•</span>
            <div><strong>Inventory modules</strong><span>Planned for a later development phase</span></div>
        </div>
    </div>
</section>
