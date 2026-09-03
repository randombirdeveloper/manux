<?php

declare(strict_types=1);

?>

<div id="tab-colors" class="designer-tab-content space-y-5">
    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-3">
        <div class="flex items-center justify-between">
            <label class="text-xs font-bold uppercase tracking-wider text-dark-muted flex items-center gap-2">
                <i class="fa-solid fa-circle-dot text-brand-500"></i>
                <span><?= htmlspecialchars(__('admin.modules.roles.designer_presets'), ENT_QUOTES, 'UTF-8') ?></span>
            </label>
            <span class="text-[10px] text-dark-muted font-medium"><?= htmlspecialchars(__('admin.modules.roles.designer_quick_colors'), ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <div class="flex items-center gap-3 flex-wrap pt-1">
            <?php foreach ($presets as $key => $preset): ?>
                <button type="button"
                        title="<?= htmlspecialchars($preset['name'], ENT_QUOTES, 'UTF-8') ?>"
                        class="btn-badge-preset w-10 h-10 rounded-full border-2 border-dark-border shadow-md transition-all hover:scale-110 active:scale-95 flex items-center justify-center text-white cursor-pointer relative"
                        data-dynamic-bg="<?= htmlspecialchars($preset['styles']['bg_color'], ENT_QUOTES, 'UTF-8') ?>"
                        data-preset-key="<?= htmlspecialchars($key, ENT_QUOTES, 'UTF-8') ?>"
                        data-bg="<?= htmlspecialchars($preset['styles']['bg_color'], ENT_QUOTES, 'UTF-8') ?>"
                        data-text="<?= htmlspecialchars($preset['styles']['text_color'], ENT_QUOTES, 'UTF-8') ?>"
                        data-border="<?= htmlspecialchars($preset['styles']['border_color'], ENT_QUOTES, 'UTF-8') ?>"
                        data-radius="<?= (int)$preset['styles']['border_radius'] ?>"
                        data-effect="<?= htmlspecialchars($preset['styles']['effect'], ENT_QUOTES, 'UTF-8') ?>">
                    <i class="fa-solid fa-check text-xs opacity-0 preset-check-icon transition-opacity drop-shadow"></i>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-3">
        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted">
            <?= htmlspecialchars(__('admin.modules.roles.designer_background_mode'), ENT_QUOTES, 'UTF-8') ?>
        </label>
        <div class="designer-btn-grid-3">
            <button type="button" data-bg-mode="solid" class="btn-bg-mode px-3 py-2 rounded-xl border border-dark-border text-xs font-semibold text-white bg-brand-600 transition-all flex items-center justify-center gap-2 cursor-pointer">
                <i class="fa-solid fa-fill text-white"></i>
                <span><?= htmlspecialchars(__('admin.modules.roles.designer_background_solid'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
            <button type="button" data-bg-mode="linear" class="btn-bg-mode px-3 py-2 rounded-xl border border-dark-border text-xs font-semibold text-dark-muted transition-all flex items-center justify-center gap-2 cursor-pointer">
                <i class="fa-solid fa-gradient text-purple-400"></i>
                <span><?= htmlspecialchars(__('admin.modules.roles.designer_background_linear'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
            <button type="button" data-bg-mode="radial" class="btn-bg-mode px-3 py-2 rounded-xl border border-dark-border text-xs font-semibold text-dark-muted transition-all flex items-center justify-center gap-2 cursor-pointer">
                <i class="fa-solid fa-circle-dot text-amber-400"></i>
                <span><?= htmlspecialchars(__('admin.modules.roles.designer_background_radial'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
            <div id="wrapper-start-color" class="p-3 bg-dark-surface border border-dark-border rounded-xl flex items-center justify-between">
                <div>
                    <span class="block text-xs font-semibold text-white"><?= htmlspecialchars(__('admin.modules.roles.designer_color_start'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span id="hex-start-color" class="font-mono text-[11px] font-bold text-brand-300 uppercase"><?= htmlspecialchars($badgeDesign->bgColorStart, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="designer-color-well" id="well-color-start" data-dynamic-bg="<?= htmlspecialchars($badgeDesign->bgColorStart, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="color" id="input-color-start" value="<?= htmlspecialchars($badgeDesign->bgColorStart, ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </div>

            <div id="wrapper-end-color" class="p-3 bg-dark-surface border border-dark-border rounded-xl flex items-center justify-between">
                <div>
                    <span class="block text-xs font-semibold text-white"><?= htmlspecialchars(__('admin.modules.roles.designer_color_end'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span id="hex-end-color" class="font-mono text-[11px] font-bold text-purple-300 uppercase"><?= htmlspecialchars($badgeDesign->bgColorEnd, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="designer-color-well" id="well-color-end" data-dynamic-bg="<?= htmlspecialchars($badgeDesign->bgColorEnd, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="color" id="input-color-end" value="<?= htmlspecialchars($badgeDesign->bgColorEnd, ENT_QUOTES, 'UTF-8') ?>">
                </div>
            </div>
        </div>

        <div id="wrapper-gradient-angle" class="space-y-2 pt-1">
            <label class="block text-xs font-semibold text-dark-muted"><?= htmlspecialchars(__('admin.modules.roles.designer_gradient_angle'), ENT_QUOTES, 'UTF-8') ?></label>
            <div class="designer-btn-grid-5">
                <?php foreach ([0 => '0° Top', 45 => '45° Diag', 90 => '90° Right', 135 => '135° Def', 180 => '180° Down'] as $ang => $angLabel): ?>
                    <button type="button" data-angle="<?= $ang ?>" class="btn-gradient-angle px-2 py-1.5 rounded-lg border border-dark-border text-[11px] font-semibold text-dark-muted hover:text-white transition-all text-center cursor-pointer">
                        <?= $angLabel ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
