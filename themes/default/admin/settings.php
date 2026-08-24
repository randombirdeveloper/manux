<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-sliders text-brand-600"></i>
                <span><?= __('admin.modules.settings.title') ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1">Configure global site settings, custom 404 page, and system modes.</p>
        </div>
    </div>

    <?php if (!empty($successMessage)): ?>
        <div class="p-4 bg-emerald-500/15 border border-emerald-500/30 rounded-xl text-emerald-400 text-sm font-semibold flex items-center gap-3">
            <i class="fa-solid fa-circle-check text-lg"></i>
            <span><?= htmlspecialchars($successMessage) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($errorMessage)): ?>
        <div class="p-4 bg-rose-500/15 border border-rose-500/30 rounded-xl text-rose-400 text-sm font-semibold flex items-center gap-3">
            <i class="fa-solid fa-triangle-exclamation text-lg"></i>
            <span><?= htmlspecialchars($errorMessage) ?></span>
        </div>
    <?php endif; ?>

    <form method="POST" action="<?= route('admin.settings.store') ?>" class="bg-dark-surface border border-dark-border rounded-xl shadow-md overflow-hidden">
        <div class="p-6 space-y-6 divide-y divide-dark-border">
            <?php foreach ($schema as $key => $meta): ?>
                <div class="pt-6 first:pt-0 space-y-2">
                    <label class="block text-sm font-bold text-white"><?= __($meta['label']) ?></label>
                    <?php if ($meta['type'] === 'boolean'): ?>
                        <label class="relative inline-flex items-center cursor-pointer">
                            <input type="checkbox" name="settings[<?= htmlspecialchars($key) ?>]" value="1" <?= $meta['value'] ? 'checked' : '' ?> class="sr-only peer">
                            <div class="w-11 h-6 bg-dark-bg peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-dark-border after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-600"></div>
                        </label>
                    <?php elseif ($meta['type'] === 'number'): ?>
                        <input type="number" class="w-full md:w-1/3 bg-dark-bg border border-dark-border rounded-lg px-4 py-2 text-sm text-white focus:border-brand-600 outline-none transition-all" name="settings[<?= htmlspecialchars($key) ?>]" value="<?= htmlspecialchars((string)$meta['value']) ?>">
                    <?php elseif ($meta['type'] === 'textarea'): ?>
                        <textarea class="w-full bg-dark-bg border border-dark-border rounded-lg px-4 py-2.5 text-sm text-white focus:border-brand-600 outline-none transition-all font-mono" rows="3" name="settings[<?= htmlspecialchars($key) ?>]"><?= htmlspecialchars((string)$meta['value']) ?></textarea>
                    <?php else: ?>
                        <input type="text" class="w-full bg-dark-bg border border-dark-border rounded-lg px-4 py-2.5 text-sm text-white focus:border-brand-600 outline-none transition-all" name="settings[<?= htmlspecialchars($key) ?>]" value="<?= htmlspecialchars((string)$meta['value']) ?>">
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="px-6 py-4 bg-dark-bg/60 border-t border-dark-border flex justify-end">
            <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-6 py-2.5 rounded-full shadow-lg shadow-brand-600/30 flex items-center gap-2 transition-all">
                <i class="fa-solid fa-floppy-disk"></i>
                <span><?= __('admin.common.save') ?> Settings</span>
            </button>
        </div>
    </form>
</div>
