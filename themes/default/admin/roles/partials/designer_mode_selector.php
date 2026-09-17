<?php

declare(strict_types=1);

?>

<div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-dark-border pb-4 gap-4">
    <div>
        <h2 class="text-lg font-bold text-white flex items-center gap-2 m-0">
            <i class="fa-solid fa-wand-magic-sparkles text-brand-500"></i>
            <span><?= sanitize(__('admin.modules.roles.badge_designer')) ?></span>
        </h2>
        <p class="text-xs text-dark-muted mt-1 m-0">
            <?= sanitize(__('admin.modules.roles.designer_description')) ?>
        </p>
    </div>

    <div class="flex items-center gap-2">
        <div class="flex items-center gap-1 bg-dark-bg p-1 rounded-xl border border-dark-border">
            <button type="button" id="btn-mode-designer" class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer border-0 <?= $badgeDesign->mode !== 'html' ? 'bg-brand-600 text-white shadow-sm' : 'text-dark-muted hover:text-white' ?>">
                <i class="fa-solid fa-palette text-[11px]"></i>
                <span><?= sanitize(__('admin.modules.roles.designer_mode_visual')) ?></span>
            </button>
            <button type="button" id="btn-mode-html" class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer border-0 <?= $badgeDesign->mode === 'html' ? 'bg-brand-600 text-white shadow-sm' : 'text-dark-muted hover:text-white' ?>">
                <i class="fa-solid fa-code text-[11px]"></i>
                <span><?= sanitize(__('admin.modules.roles.designer_mode_html')) ?></span>
            </button>
        </div>

        <button type="button" id="btn-reset-designer" class="px-3 py-1.5 rounded-xl border border-dark-border bg-dark-bg text-dark-muted hover:text-rose-400 hover:border-rose-500/40 text-xs font-semibold transition-all flex items-center gap-1.5 cursor-pointer" title="<?= sanitize(__('admin.modules.roles.designer_reset_title')) ?>">
            <i class="fa-solid fa-rotate-left text-[11px]"></i>
            <span><?= sanitize(__('admin.modules.roles.designer_reset')) ?></span>
        </button>
    </div>
</div>
