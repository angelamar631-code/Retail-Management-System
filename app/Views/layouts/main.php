<?php
use App\Core\Config;

$title = isset($title) && is_string($title) ? $title : 'Dashboard';
$appName = Config::env('APP_NAME', 'Retail Inventory System');
$authUser = isset($_SESSION['auth_user']) && is_array($_SESSION['auth_user']) ? $_SESSION['auth_user'] : null;
$isAdministrator = $authUser !== null && ($authUser['role'] ?? '') === 'Administrator';
$displayName = $authUser !== null && is_string($authUser['name'] ?? null) ? $authUser['name'] : '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#14213d">
    <title><?= e($title) ?> | <?= e($appName) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="<?= e(app_url('assets/css/app.css')) ?>" rel="stylesheet">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="appSidebar" aria-labelledby="sidebarTitle">
        <div class="sidebar-brand">
            <div class="brand-mark" aria-hidden="true">R</div>
            <div>
                <div class="brand-name"><?= e($appName) ?></div>
                <div class="brand-caption">Inventory workspace</div>
            </div>
            <button type="button" class="btn-close btn-close-white d-lg-none ms-auto"
                    data-bs-dismiss="offcanvas" data-bs-target="#appSidebar" aria-label="Close navigation"></button>
        </div>
        <h2 class="visually-hidden" id="sidebarTitle">Main navigation</h2>
        <nav class="sidebar-nav" aria-label="Main navigation">
            <div class="nav-section-label">Workspace</div>
            <?php if ($authUser !== null): ?>
                <a class="sidebar-link active" href="<?= e(app_url('dashboard')) ?>" aria-current="page">
                    <span class="nav-icon" aria-hidden="true">▦</span><span>Dashboard</span>
                </a>
            <?php else: ?>
                <a class="sidebar-link active" href="<?= e(app_url('login')) ?>" aria-current="page">
                    <span class="nav-icon" aria-hidden="true">↪</span><span>Sign in</span>
                </a>
            <?php endif; ?>
            <div class="nav-section-label mt-4">Management</div>
            <span class="sidebar-link disabled" aria-disabled="true"><span class="nav-icon" aria-hidden="true">▤</span><span>Products</span><small>Later</small></span>
            <span class="sidebar-link disabled" aria-disabled="true"><span class="nav-icon" aria-hidden="true">◫</span><span>Categories</span></span>
            <span class="sidebar-link disabled" aria-disabled="true"><span class="nav-icon" aria-hidden="true">♧</span><span>Suppliers</span></span>
            <span class="sidebar-link disabled" aria-disabled="true"><span class="nav-icon" aria-hidden="true">⇄</span><span>Stock movements</span></span>
            <?php if ($isAdministrator): ?>
                <a class="sidebar-link<?= str_starts_with($_SERVER['REQUEST_URI'] ?? '', app_url('users')) ? ' active' : '' ?>"
                   href="<?= e(app_url('users')) ?>">
                    <span class="nav-icon" aria-hidden="true">♙</span><span>Users</span>
                </a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-footer">
            <span class="status-dot" aria-hidden="true"></span>
            <span><?= $authUser !== null ? 'Signed in securely' : 'Authentication required' ?></span>
        </div>
    </aside>

    <div class="app-main">
        <header class="topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-menu d-lg-none" type="button" data-bs-toggle="offcanvas"
                        data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Open navigation">
                    <span aria-hidden="true">☰</span>
                </button>
                <div class="topbar-context">
                    <span class="topbar-eyebrow">Retail operations</span>
                    <span class="topbar-title"><?= e($title) ?></span>
                </div>
            </div>
            <div class="topbar-user">
                <?php if ($authUser !== null): ?>
                    <span class="user-avatar" aria-hidden="true"><?= e(strtoupper(substr($displayName, 0, 1))) ?></span>
                    <span class="user-identity">
                        <strong><?= e($displayName) ?></strong>
                        <small><?= e((string) ($authUser['role'] ?? '')) ?></small>
                    </span>
                    <form method="post" action="<?= e(app_url('logout')) ?>" class="m-0">
                        <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
                        <button class="btn btn-sm btn-outline-secondary" type="submit">Sign out</button>
                    </form>
                <?php else: ?>
                    <span class="user-avatar" aria-hidden="true">G</span>
                    <span class="d-none d-sm-inline">Guest</span>
                <?php endif; ?>
            </div>
        </header>

        <main class="content-area">
            <?php foreach ($flashMessages as $message): ?>
                <?php if (is_array($message) && isset($message['type'], $message['message'])): ?>
                    <div class="alert alert-<?= e($message['type']) ?> alert-dismissible fade show" role="alert">
                        <?= e($message['message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
            <?= $content ?>
        </main>
        <footer class="app-footer">
            <span><?= e($appName) ?></span>
            <span>Single-store inventory</span>
        </footer>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="<?= e(app_url('assets/js/app.js')) ?>" defer></script>
</body>
</html>
