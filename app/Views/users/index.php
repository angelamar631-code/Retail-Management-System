<section class="page-heading">
    <div>
        <p class="eyebrow mb-2">Administration</p>
        <h1 class="page-title">User management</h1>
        <p class="page-subtitle">Create accounts, assign roles, and control access to the system.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(app_url('users/create')) ?>">Create user</a>
</section>

<div class="users-toolbar">
    <form class="users-search" method="get" action="<?= e(app_url('users')) ?>">
        <label class="visually-hidden" for="user-search">Search users</label>
        <input class="form-control" id="user-search" name="search" type="search" maxlength="100"
               value="<?= e($search) ?>" placeholder="Search name or email">
        <button class="btn btn-outline-secondary" type="submit">Search</button>
    </form>
    <span class="text-secondary small"><?= count($users) ?> account<?= count($users) === 1 ? '' : 's' ?></span>
</div>

<section class="table-card">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
            <tr>
                <th scope="col">User</th>
                <th scope="col">Role</th>
                <th scope="col">Status</th>
                <th scope="col">Created</th>
                <th scope="col" class="text-end">Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($users === []): ?>
                <tr><td class="py-5 text-center text-secondary" colspan="5">No users match this search.</td></tr>
            <?php else: ?>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td>
                            <div class="user-name-cell"><?= e($user['name']) ?></div>
                            <div class="small text-secondary"><?= e($user['email']) ?></div>
                        </td>
                        <td><?= e($user['role_name']) ?></td>
                        <td>
                            <span class="status-pill <?= (int) $user['is_active'] === 1 ? 'active' : 'inactive' ?>">
                                <?= (int) $user['is_active'] === 1 ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td><?= e(date('Y-m-d', strtotime((string) $user['created_at']))) ?></td>
                        <td>
                            <div class="account-actions">
                                <a class="btn btn-sm btn-outline-primary"
                                   href="<?= e(app_url('users/edit?id=' . (int) $user['id'])) ?>">Edit</a>
                                <form method="post" action="<?= e(app_url('users/status')) ?>" class="m-0">
                                    <input type="hidden" name="_csrf" value="<?= e(\App\Core\Csrf::token()) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
                                    <input type="hidden" name="is_active" value="<?= (int) $user['is_active'] === 1 ? '0' : '1' ?>">
                                    <button class="btn btn-sm btn-outline-secondary" type="submit">
                                        <?= (int) $user['is_active'] === 1 ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<p class="section-caption mt-3">Accounts are deactivated rather than deleted, preserving references in audit and inventory history.</p>
