<?php

declare(strict_types=1);

?>

<div id="tab-colors" class="designer-tab-content space-y-5">
    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-3">
        <div class="flex items-center justify-between">
            <label class="text-xs font-bold uppercase tracking-wider text-dark-muted flex items-center gap-2">
                <i class="fa-solid fa-circle-dot text-brand-500"></i>
                <span><?= sanitize(__('admin.modules.roles.designer_presets')) ?></span>
            </label>
            <span class="text-[10px] text-dark-muted font-medium"><?= sanitize(__('admin.modules.roles.designer_quick_colors')) ?></span>
        </div>

        <div class="flex items-center gap-3 flex-wrap pt-1">
            <?php foreach ($presets as $key => $preset): ?>
                <button type="button"
                        title="<?= sanitize($preset['name']) ?>"
                        class="btn-badge-preset w-10 h-10 rounded-full border-2 border-dark-border shadow-md transition-all hover:scale-110 active:scale-95 flex items-center justify-center text-white cursor-pointer relative"
                        data-dynamic-bg="<?= sanitize($preset['styles']['bg_color']) ?>"
                        data-preset-key="<?= sanitize($key) ?>"
                        data-bg="<?= sanitize($preset['styles']['bg_color']) ?>"
                        data-text="<?= sanitize($preset['styles']['text_color']) ?>"
                        data-border="<?= sanitize($preset['styles']['border_color']) ?>"
                        data-radius="<?= (int)$preset['styles']['border_radius'] ?>"
                        data-effect="<?= sanitize($preset['styles']['effect']) ?>">
                    <i class="fa-solid fa-check text-xs opacity-0 preset-check-icon transition-opacity drop-shadow"></i>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-3">
        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted">
            <?= sanitize(__('admin.modules.roles.designer_background_mode')) ?>
        </label>
        <div class="designer-btn-grid-3">
            <button type="button" data-bg-mode="solid" class="btn-bg-mode px-3 py-2 rounded-xl border border-dark-border text-xs font-semibold text-white bg-brand-600 transition-all flex items-center justify-center gap-2 cursor-pointer">
                <i class="fa-solid fa-fill text-white"></i>
                <span><?= sanitize(__('admin.modules.roles.designer_background_solid')) ?></span>
            </button>
            <button type="button" data-bg-mode="linear" class="btn-bg-mode px-3 py-2 rounded-xl border border-dark-border text-xs font-semibold text-dark-muted transition-all flex items-center justify-center gap-2 cursor-pointer">
                <i class="fa-solid fa-gradient text-purple-400"></i>
                <span><?= sanitize(__('admin.modules.roles.designer_background_linear')) ?></span>
            </button>
            <button type="button" data-bg-mode="radial" class="btn-bg-mode px-3 py-2 rounded-xl border border-dark-border text-xs font-semibold text-dark-muted transition-all flex items-center justify-center gap-2 cursor-pointer">
                <i class="fa-solid fa-circle-dot text-amber-400"></i>
                <span><?= sanitize(__('admin.modules.roles.designer_background_radial')) ?></span>
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
            <div id="wrapper-start-color" class="p-3 bg-dark-surface border border-dark-border rounded-xl flex items-center justify-between">
                <div>
                    <span class="block text-xs font-semibold text-white"><?= sanitize(__('admin.modules.roles.designer_color_start')) ?></span>
                    <span id="hex-start-color" class="font-mono text-[11px] font-bold text-brand-300 uppercase"><?= sanitize($badgeDesign->bgColorStart) ?></span>
                </div>
                <div class="designer-color-well" id="well-color-start" data-dynamic-bg="<?= sanitize($badgeDesign->bgColorStart) ?>">
                    <input type="color" id="input-color-start" value="<?= sanitize($badgeDesign->bgColorStart) ?>">
                </div>
            </div>

            <div id="wrapper-end-color" class="p-3 bg-dark-surface border border-dark-border rounded-xl flex items-center justify-between">
                <div>
                    <span class="block text-xs font-semibold text-white"><?= sanitize(__('admin.modules.roles.designer_color_end')) ?></span>
                    <span id="hex-end-color" class="font-mono text-[11px] font-bold text-purple-300 uppercase"><?= sanitize($badgeDesign->bgColorEnd) ?></span>
                </div>
                <div class="designer-color-well" id="well-color-end" data-dynamic-bg="<?= sanitize($badgeDesign->bgColorEnd) ?>">
                    <input type="color" id="input-color-end" value="<?= sanitize($badgeDesign->bgColorEnd) ?>">
                </div>
            </div>
        </div>

        <div id="wrapper-gradient-angle" class="space-y-2 pt-1">
            <label class="block text-xs font-semibold text-dark-muted"><?= sanitize(__('admin.modules.roles.designer_gradient_angle')) ?></label>
            <div class="designer-btn-grid-5">
                <button type="button" data-angle="0" class="btn-gradient-angle px-2 py-1.5 rounded-lg border border-dark-border text-[11px] font-semibold text-dark-muted hover:text-white transition-all text-center cursor-pointer">
                    <?= sanitize((string)__('admin.modules.roles.designer_angle_top')) ?>
                </button>
                <button type="button" data-angle="45" class="btn-gradient-angle px-2 py-1.5 rounded-lg border border-dark-border text-[11px] font-semibold text-dark-muted hover:text-white transition-all text-center cursor-pointer">
                    <?= sanitize((string)__('admin.modules.roles.designer_angle_diagonal')) ?>
                </button>
                <button type="button" data-angle="90" class="btn-gradient-angle px-2 py-1.5 rounded-lg border border-dark-border text-[11px] font-semibold text-dark-muted hover:text-white transition-all text-center cursor-pointer">
                    <?= sanitize((string)__('admin.modules.roles.designer_angle_right')) ?>
                </button>
                <button type="button" data-angle="135" class="btn-gradient-angle px-2 py-1.5 rounded-lg border border-dark-border text-[11px] font-semibold text-dark-muted hover:text-white transition-all text-center cursor-pointer">
                    <?= sanitize((string)__('admin.modules.roles.designer_angle_default')) ?>
                </button>
                <button type="button" data-angle="180" class="btn-gradient-angle px-2 py-1.5 rounded-lg border border-dark-border text-[11px] font-semibold text-dark-muted hover:text-white transition-all text-center cursor-pointer">
                    <?= sanitize((string)__('admin.modules.roles.designer_angle_down')) ?>
                </button>
            </div>
        </div>
    </div>
</div>
