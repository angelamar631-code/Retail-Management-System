<section class="page-heading d-flex flex-wrap justify-content-between align-items-start gap-3">
    <div><p class="eyebrow mb-2">Administration</p><h1 class="page-title">System settings</h1><p class="page-subtitle">Manage non-secret typed application values. Keep passwords and tokens in environment configuration.</p></div>
    <a class="btn btn-primary" href="<?= e(app_url('settings/create')) ?>">Add setting</a>
</section>
<section class="section-card">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Key</th><th>Type</th><th>Value</th><th>Last updated</th><th class="text-end">Action</th></tr></thead>
            <tbody>
            <?php foreach ($settings as $setting): ?>
                <tr>
                    <td class="fw-semibold"><?= e($setting['setting_key']) ?></td><td><span class="badge text-bg-light border"><?= e($setting['setting_type']) ?></span></td>
                    <td><pre class="small setting-value"><?= e($setting['setting_value']) ?></pre></td>
                    <td class="text-nowrap"><small><?= e($setting['updated_by_name'] ?: '—') ?><br><?= e(date('Y-m-d H:i', strtotime($setting['updated_at']))) ?></small></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= e(app_url('settings/edit?id=' . (int) $setting['id'])) ?>">Edit</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if ($settings === []): ?><tr><td colspan="5" class="text-center text-secondary py-4">No system settings have been added.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
