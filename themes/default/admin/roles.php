<div class="flex flex-col gap-6">
    <div class="flex justify-between items-center">
        <h3 class="text-xl font-bold m-0"><?= __('admin.modules.roles.title') ?></h3>
        <div class="flex gap-2">
            <button type="button" id="btn-select-all" class="btn btn-secondary btn-sm"><?= __('admin.common.select_all') ?></button>
            <button type="button" id="btn-deselect-all" class="btn btn-secondary btn-sm"><?= __('admin.common.deselect_all') ?></button>
            <button type="button" class="btn btn-primary btn-sm"><?= __('admin.common.save') ?></button>
        </div>
    </div>

    <div class="card p-4">
        <input type="text" id="permission-search" class="input" placeholder="<?= __('admin.modules.roles.search_permissions') ?>">
    </div>

    <div class="accordion" id="permission-accordion">
        <?php foreach ($permissionGroups as $groupKey => $group): ?>
            <div class="accordion-item open permission-group-item">
                <div class="accordion-header">
                    <span><?= htmlspecialchars($group['title']) ?></span>
                    <div class="flex items-center gap-2">
                        <button type="button" class="btn btn-ghost btn-sm group-select-toggle">Toggle All</button>
                        <span>▼</span>
                    </div>
                </div>
                <div class="accordion-content">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <?php foreach ($group['permissions'] as $permKey => $permLabel): ?>
                            <label class="flex items-center gap-2 cursor-pointer perm-item" data-label="<?= strtolower(htmlspecialchars($permLabel)) ?>">
                                <input type="checkbox" name="permissions[]" value="<?= htmlspecialchars($permKey) ?>" class="perm-checkbox" checked>
                                <span><?= htmlspecialchars($permLabel) ?></span>
                                <span class="text-xs text-muted">(<?= htmlspecialchars($permKey) ?>)</span>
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
                const item = header.closest('.accordion-item');
                item.classList.toggle('open');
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
                const item = btn.closest('.accordion-item');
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
