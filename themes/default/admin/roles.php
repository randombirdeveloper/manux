<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-user-shield text-brand-600"></i>
                <span><?= __('admin.modules.roles.title') ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1">Granular RBAC permission matrix and role inheritance manager.</p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" id="btn-select-all" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-dark-surface border border-dark-border text-dark-muted hover:text-white transition-all"><?= __('admin.common.select_all') ?></button>
            <button type="button" id="btn-deselect-all" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold bg-dark-surface border border-dark-border text-dark-muted hover:text-white transition-all"><?= __('admin.common.deselect_all') ?></button>
            <button type="button" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-5 py-2 rounded-full shadow-lg shadow-brand-600/30 flex items-center gap-2 transition-all">
                <i class="fa-solid fa-floppy-disk"></i>
                <span><?= __('admin.common.save') ?> Permissions</span>
            </button>
        </div>
    </div>

    <!-- Permission Search Bar -->
    <div class="bg-dark-surface border border-dark-border rounded-xl p-4 shadow-md">
        <div class="relative w-full">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-sm"></i>
            <input type="text" id="permission-search" class="w-full bg-dark-bg border border-dark-border rounded-lg py-2 pl-10 pr-4 text-sm text-white placeholder:text-dark-muted focus:border-brand-600 outline-none transition-all" placeholder="<?= __('admin.modules.roles.search_permissions') ?>">
        </div>
    </div>

    <!-- Permission Accordion Groups -->
    <div class="space-y-4" id="permission-accordion">
        <?php foreach ($permissionGroups as $groupKey => $group): ?>
            <div class="bg-dark-surface border border-dark-border rounded-xl overflow-hidden shadow-md permission-group-item">
                <div class="accordion-header px-6 py-4 bg-dark-bg/40 flex items-center justify-between cursor-pointer border-b border-dark-border select-none hover:bg-dark-hover/40 transition-colors">
                    <h3 class="text-sm font-bold text-white m-0 flex items-center gap-2">
                        <i class="fa-solid fa-layer-group text-brand-600"></i>
                        <span><?= htmlspecialchars($group['title']) ?></span>
                    </h3>
                    <div class="flex items-center gap-3">
                        <button type="button" class="px-2.5 py-1 rounded bg-dark-bg border border-dark-border text-[11px] font-semibold text-dark-muted hover:text-white transition-all group-select-toggle">Toggle Group</button>
                        <i class="fa-solid fa-chevron-down text-xs text-dark-muted transition-transform"></i>
                    </div>
                </div>
                <div class="p-6 accordion-content">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <?php foreach ($group['permissions'] as $permKey => $permLabel): ?>
                            <label class="flex items-center gap-3 p-3 rounded-lg bg-dark-bg/60 border border-dark-border hover:border-brand-600/50 cursor-pointer transition-all perm-item" data-label="<?= strtolower(htmlspecialchars($permLabel)) ?>">
                                <input type="checkbox" name="permissions[]" value="<?= htmlspecialchars($permKey) ?>" class="w-4 h-4 text-brand-600 rounded bg-dark-surface border-dark-border focus:ring-brand-600 perm-checkbox" checked>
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
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('.accordion-header').forEach(header => {
            header.addEventListener('click', (e) => {
                if (e.target.classList.contains('group-select-toggle')) return;
                const item = header.closest('.permission-group-item');
                const content = item.querySelector('.accordion-content');
                content.classList.toggle('hidden');
            });
        });

        document.getElementById('btn-select-all')?.addEventListener('click', () => {
            document.querySelectorAll('.perm-checkbox').forEach(cb => cb.checked = true);
        });

        document.getElementById('btn-deselect-all')?.addEventListener('click', () => {
            document.querySelectorAll('.perm-checkbox').forEach(cb => cb.checked = false);
        });

        document.querySelectorAll('.group-select-toggle').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const item = btn.closest('.permission-group-item');
                const checkboxes = item.querySelectorAll('.perm-checkbox');
                const allChecked = Array.from(checkboxes).every(cb => cb.checked);
                checkboxes.forEach(cb => cb.checked = !allChecked);
            });
        });

        const searchInput = document.getElementById('permission-search');
        if (searchInput) {
            searchInput.addEventListener('input', (e) => {
                const query = e.target.value.toLowerCase().trim();
                document.querySelectorAll('.perm-item').forEach(item => {
                    const text = item.getAttribute('data-label');
                    const match = text.includes(query);
                    item.style.display = match ? 'flex' : 'none';
                });
            });
        }
    });
</script>
