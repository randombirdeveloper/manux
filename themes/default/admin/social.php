<div class="flex flex-col gap-6">
    <div class="flex justify-between items-center">
        <h3 class="text-xl font-bold m-0"><?= __('admin.modules.social.title') ?></h3>
        <button type="button" id="btn-add-platform" class="btn btn-primary btn-sm">+ <?= __('admin.modules.social.add') ?></button>
    </div>

    <div class="card p-4">
        <div id="social-list" class="flex flex-col gap-3">
            <?php foreach ($socialLinks as $item): ?>
                <div class="flex gap-3 items-center social-item">
                    <input type="text" class="input w-1/3" placeholder="<?= __('admin.modules.social.platform') ?>" value="<?= htmlspecialchars($item['platform']) ?>">
                    <input type="url" class="input flex-1" placeholder="<?= __('admin.modules.social.url') ?>" value="<?= htmlspecialchars($item['url']) ?>">
                    <button type="button" class="btn btn-danger btn-sm btn-remove-item">✕</button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const list = document.getElementById('social-list');
        document.getElementById('btn-add-platform')?.addEventListener('click', () => {
            const row = document.createElement('div');
            row.className = 'flex gap-3 items-center social-item';
            row.innerHTML = `
                <input type="text" class="input w-1/3" placeholder="<?= __('admin.modules.social.platform') ?>">
                <input type="url" class="input flex-1" placeholder="<?= __('admin.modules.social.url') ?>">
                <button type="button" class="btn btn-danger btn-sm btn-remove-item">✕</button>
            `;
            list.appendChild(row);
        });

        list.addEventListener('click', (e) => {
            if (e.target.classList.contains('btn-remove-item')) {
                e.target.closest('.social-item').remove();
            }
        });
    });
</script>
