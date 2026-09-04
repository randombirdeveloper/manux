<?php

declare(strict_types=1);

?>

<div class="space-y-6 max-w-4xl mx-auto">
    <div>
        <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
            <i class="fa-solid fa-user-slash text-rose-500"></i>
            <span><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></span>
        </h1>
        <p class="text-xs text-dark-muted mt-1 m-0">
            <?= htmlspecialchars(__('admin.modules.blocks.subtitle'), ENT_QUOTES, 'UTF-8') ?>
        </p>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-2xl p-6 shadow-xl space-y-6">
        <form action="<?= route('admin.blocks.settings.update') ?>" method="POST" class="space-y-6">
            <?= csrf_field() ?>
            <div class="space-y-4">
                <h3 class="text-sm font-bold text-brand-400 m-0 flex items-center gap-2 border-b border-dark-border/60 pb-3">
                    <i class="fa-solid fa-sliders"></i>
                    <span><?= htmlspecialchars(__('admin.modules.blocks.restriction_policies'), ENT_QUOTES, 'UTF-8') ?></span>
                </h3>
                <?= $formHtml ?>
            </div>

            <div class="space-y-4 pt-4 border-t border-dark-border/60">
                <h3 class="text-sm font-bold text-amber-400 m-0 flex items-center gap-2 border-b border-dark-border/60 pb-3">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span><?= htmlspecialchars(__('admin.modules.blocks.role_limits_title'), ENT_QUOTES, 'UTF-8') ?></span>
                </h3>
                <p class="text-xs text-dark-muted m-0">
                    <?= htmlspecialchars(__('admin.modules.blocks.role_limits_help'), ENT_QUOTES, 'UTF-8') ?>
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                    <?php foreach ($roleLimits as $roleId => $data): ?>
                        <div class="bg-dark-bg/60 border border-dark-border rounded-xl p-3.5 space-y-2">
                            <label class="block text-xs font-bold text-white"><?= htmlspecialchars((string)$data['name'], ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="number" name="role_limits[<?= (int)$roleId ?>]" value="<?= (int)$data['max_blocks'] ?>" class="w-full bg-dark-bg border border-dark-border rounded-lg px-3 py-1.5 text-xs text-white outline-none focus:border-brand-600">
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="pt-4 border-t border-dark-border/60 flex justify-end">
                <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-6 py-2.5 rounded-full transition-all cursor-pointer shadow-md shadow-brand-600/30">
                    <?= htmlspecialchars(__('admin.common.save'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </div>
        </form>
    </div>
</div>
