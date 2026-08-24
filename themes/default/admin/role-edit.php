<div class="space-y-6">
    <!-- Success Banner -->
    <?php if (!empty($success)): ?>
        <div class="p-4 bg-emerald-500/15 border border-emerald-500/30 rounded-xl text-emerald-400 text-xs font-semibold flex items-center gap-3">
            <i class="fa-solid fa-circle-check text-base"></i>
            <span><?= htmlspecialchars($success) ?></span>
        </div>
    <?php endif; ?>

    <!-- Header Actions -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <a href="<?= route('admin.roles') ?>" class="text-dark-muted hover:text-white transition-colors" title="<?= __('admin.common.back') ?>">
                    <i class="fa-solid fa-arrow-left text-lg"></i>
                </a>
                <h1 class="text-2xl font-bold text-white m-0 flex items-center gap-2">
                    <i class="fa-solid fa-key text-brand-600"></i>
                    <span><?= htmlspecialchars($pageTitle) ?></span>
                </h1>
            </div>
            <p class="text-xs text-dark-muted m-0 mt-1">Configure role permissions and access levels for <strong><?= htmlspecialchars($roleName) ?></strong>.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" data-action="select-all" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-dark-surface border border-dark-border text-dark-muted hover:text-white transition-all"><?= __('admin.common.select_all') ?></button>
            <button type="button" data-action="deselect-all" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-dark-surface border border-dark-border text-dark-muted hover:text-white transition-all"><?= __('admin.common.deselect_all') ?></button>
            <button type="submit" form="permissions-form" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-5 py-2.5 rounded-full shadow-lg shadow-brand-600/30 flex items-center gap-2 transition-all">
                <i class="fa-solid fa-floppy-disk"></i>
                <span><?= __('admin.modules.roles.save_permissions') ?></span>
            </button>
        </div>
    </div>

    <!-- Permission Search Bar -->
    <div class="bg-dark-surface border border-dark-border rounded-xl p-4 shadow-md">
        <div class="relative w-full">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-sm"></i>
            <input type="text" data-permission-search class="w-full bg-dark-bg border border-dark-border rounded-lg py-2.5 pl-10 pr-4 text-sm text-white placeholder:text-dark-muted focus:border-brand-600 outline-none transition-all" placeholder="<?= __('admin.modules.roles.search_permissions') ?>">
        </div>
    </div>

    <!-- Permission Accordion Groups Form -->
    <form id="permissions-form" action="<?= route('admin.roles.store') ?>" method="POST" class="space-y-4">
        <input type="hidden" name="role_id" value="<?= htmlspecialchars((string)($roleId ?? 1)) ?>">

        <?php if (!empty($permissionGroups)): ?>
            <?php foreach ($permissionGroups as $groupKey => $group): ?>
                <?php $groupId = "perm-group-" . htmlspecialchars($groupKey); ?>
                <div class="bg-dark-surface border border-dark-border rounded-xl overflow-hidden shadow-md" data-permission-group>
                    <div class="px-6 py-4 bg-dark-bg/40 flex items-center justify-between cursor-pointer border-b border-dark-border select-none hover:bg-dark-hover/40 transition-colors" data-accordion-toggle="<?= $groupId ?>">
                        <h3 class="text-sm font-bold text-white m-0 flex items-center gap-2">
                            <i class="fa-solid fa-layer-group text-brand-600"></i>
                            <span><?= htmlspecialchars($group['title']) ?></span>
                        </h3>
                        <div class="flex items-center gap-3">
                            <button type="button" data-group-toggle class="px-2.5 py-1 rounded bg-dark-bg border border-dark-border text-[11px] font-semibold text-dark-muted hover:text-white transition-all"><?= __('admin.common.toggle_group') ?></button>
                            <i class="fa-solid fa-chevron-down text-xs text-dark-muted transition-transform duration-200" data-chevron></i>
                        </div>
                    </div>
                    <div id="<?= $groupId ?>" class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <?php foreach ($group['permissions'] as $permKey => $permLabel): ?>
                                <label class="checkbox-wrapper flex items-center gap-3 p-3.5 rounded-xl bg-dark-bg border border-brand-600/50 bg-brand-600/5 hover:border-brand-600/50 cursor-pointer transition-all" data-perm-item="<?= strtolower(htmlspecialchars($permLabel . ' ' . $permKey)) ?>">
                                    <input type="checkbox" name="permissions[]" value="<?= htmlspecialchars($permKey) ?>" class="custom-checkbox" data-perm-checkbox checked>
                                    <div class="overflow-hidden">
                                        <p class="text-xs font-semibold text-white m-0"><?= htmlspecialchars($permLabel) ?></p>
                                        <p class="text-[10px] font-mono text-dark-muted m-0 mt-0.5"><?= htmlspecialchars($permKey) ?></p>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </form>
</div>
