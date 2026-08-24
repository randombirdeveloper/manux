<div class="flex flex-col gap-6">
    <div class="flex justify-between items-center">
        <h3 class="text-xl font-bold m-0"><?= __('admin.modules.settings.title') ?></h3>
        <button class="btn btn-primary btn-sm"><?= __('admin.common.save') ?></button>
    </div>

    <div class="card">
        <div class="card-body flex flex-col gap-4">
            <?php foreach ($schema as $key => $meta): ?>
                <div class="flex flex-col gap-1 border-b pb-4">
                    <label class="label text-base font-semibold"><?= __($meta['label']) ?></label>
                    <?php if ($meta['type'] === 'boolean'): ?>
                        <label class="switch">
                            <input type="checkbox" name="settings[<?= htmlspecialchars($key) ?>]" <?= $meta['value'] ? 'checked' : '' ?>>
                            <span class="slider"></span>
                        </label>
                    <?php elseif ($meta['type'] === 'number'): ?>
                        <input type="number" class="input w-1/3" name="settings[<?= htmlspecialchars($key) ?>]" value="<?= htmlspecialchars((string)$meta['value']) ?>">
                    <?php else: ?>
                        <input type="text" class="input" name="settings[<?= htmlspecialchars($key) ?>]" value="<?= htmlspecialchars((string)$meta['value']) ?>">
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
