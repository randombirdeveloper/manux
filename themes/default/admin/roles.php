<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-user-shield text-brand-600"></i>
                <span><?= __('admin.modules.roles.title') ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1">Granular RBAC permission matrix and role inheritance manager. Select a role to configure permissions.</p>
        </div>
    </div>

    <!-- Roles Table Component (Responsive Desktop Table / Mobile Cards) -->
    <div class="space-y-4">
        <?php if (isset($rolesTable) && $rolesTable instanceof \App\Table\TableBuilder): ?>
            <?= $rolesTable->render() ?>
        <?php endif; ?>
    </div>
</div>
