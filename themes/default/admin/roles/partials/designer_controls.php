<?php

declare(strict_types=1);

?>

<div id="tab-spacing" class="designer-tab-content hidden space-y-5">
    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-4">
        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted flex items-center gap-2">
            <i class="fa-solid fa-ruler-combined text-brand-500"></i>
            <span><?= htmlspecialchars(__('admin.modules.roles.designer_spacing'), ENT_QUOTES, 'UTF-8') ?></span>
        </label>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <div class="flex items-center justify-between text-xs font-semibold text-dark-muted mb-2">
                    <span><?= htmlspecialchars(__('admin.modules.roles.designer_padding_x'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span id="label-padding-x" class="font-mono text-white font-bold bg-dark-surface px-2 py-0.5 rounded-md border border-dark-border text-[11px]"><?= (int)$badgeDesign->paddingX . 'px' ?></span>
                </div>
                <input type="range" id="input-padding-x" min="4" max="36" value="<?= (int)$badgeDesign->paddingX ?>" class="designer-range-input">
            </div>
            <div>
                <div class="flex items-center justify-between text-xs font-semibold text-dark-muted mb-2">
                    <span><?= htmlspecialchars(__('admin.modules.roles.designer_padding_y'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span id="label-padding-y" class="font-mono text-white font-bold bg-dark-surface px-2 py-0.5 rounded-md border border-dark-border text-[11px]"><?= (int)$badgeDesign->paddingY . 'px' ?></span>
                </div>
                <input type="range" id="input-padding-y" min="1" max="16" value="<?= (int)$badgeDesign->paddingY ?>" class="designer-range-input">
            </div>
        </div>
    </div>

    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-4">
        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted flex items-center gap-2">
            <i class="fa-solid fa-text-height text-purple-400"></i>
            <span><?= htmlspecialchars(__('admin.modules.roles.designer_typography'), ENT_QUOTES, 'UTF-8') ?></span>
        </label>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <div class="flex items-center justify-between text-xs font-semibold text-dark-muted mb-2">
                    <span><?= htmlspecialchars(__('admin.modules.roles.designer_font_size'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span id="label-font-size" class="font-mono text-white font-bold bg-dark-surface px-2 py-0.5 rounded-md border border-dark-border text-[11px]"><?= (int)$badgeDesign->fontSize . 'px' ?></span>
                </div>
                <input type="range" id="input-font-size" min="9" max="20" value="<?= (int)$badgeDesign->fontSize ?>" class="designer-range-input">
            </div>
            <div>
                <div class="flex items-center justify-between text-xs font-semibold text-dark-muted mb-2">
                    <span><?= htmlspecialchars(__('admin.modules.roles.designer_letter_spacing'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span id="label-letter-spacing" class="font-mono text-white font-bold bg-dark-surface px-2 py-0.5 rounded-md border border-dark-border text-[11px]"><?= (int)$badgeDesign->letterSpacing . 'px' ?></span>
                </div>
                <input type="range" id="input-letter-spacing" min="0" max="6" value="<?= (int)$badgeDesign->letterSpacing ?>" class="designer-range-input">
            </div>
        </div>
    </div>
</div>

<div id="tab-borders" class="designer-tab-content hidden space-y-5">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="p-3 bg-dark-bg border border-dark-border rounded-2xl flex items-center justify-between">
            <div>
                <span class="block text-xs font-bold text-white"><?= htmlspecialchars(__('admin.modules.roles.designer_text_color'), ENT_QUOTES, 'UTF-8') ?></span>
                <span id="hex-text-color" class="font-mono text-[11px] font-bold text-emerald-400 uppercase"><?= htmlspecialchars($badgeDesign->textColor, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="designer-color-well" id="well-text-color" data-dynamic-bg="<?= htmlspecialchars($badgeDesign->textColor, ENT_QUOTES, 'UTF-8') ?>">
                <input type="color" id="input-text-color" value="<?= htmlspecialchars($badgeDesign->textColor, ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>
        <div class="p-3 bg-dark-bg border border-dark-border rounded-2xl flex items-center justify-between">
            <div>
                <span class="block text-xs font-bold text-white"><?= htmlspecialchars(__('admin.modules.roles.designer_border_color'), ENT_QUOTES, 'UTF-8') ?></span>
                <span id="hex-border-color" class="font-mono text-[11px] font-bold text-amber-400 uppercase"><?= htmlspecialchars($badgeDesign->borderColor, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="designer-color-well" id="well-border-color" data-dynamic-bg="<?= htmlspecialchars($badgeDesign->borderColor, ENT_QUOTES, 'UTF-8') ?>">
                <input type="color" id="input-border-color" value="<?= htmlspecialchars($badgeDesign->borderColor, ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>
    </div>

    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-4">
        <div>
            <div class="flex items-center justify-between text-xs font-semibold text-dark-muted mb-2">
                <span><?= htmlspecialchars(__('admin.modules.roles.designer_border_radius'), ENT_QUOTES, 'UTF-8') ?></span>
                <span id="label-border-radius" class="font-mono text-white font-bold bg-dark-surface px-2 py-0.5 rounded-md border border-dark-border text-[11px]"><?= (int)$badgeDesign->borderRadius . 'px' ?></span>
            </div>
            <input type="range" id="input-border-radius" min="0" max="30" value="<?= (int)$badgeDesign->borderRadius ?>" class="designer-range-input">
        </div>
        <div>
            <div class="flex items-center justify-between text-xs font-semibold text-dark-muted mb-2">
                <span><?= htmlspecialchars(__('admin.modules.roles.designer_border_width'), ENT_QUOTES, 'UTF-8') ?></span>
                <span id="label-border-width" class="font-mono text-white font-bold bg-dark-surface px-2 py-0.5 rounded-md border border-dark-border text-[11px]"><?= (int)$badgeDesign->borderWidth . 'px' ?></span>
            </div>
            <input type="range" id="input-border-width" min="0" max="6" value="<?= (int)$badgeDesign->borderWidth ?>" class="designer-range-input">
        </div>
    </div>

    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-2">
        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted"><?= htmlspecialchars(__('admin.modules.roles.designer_border_style'), ENT_QUOTES, 'UTF-8') ?></label>
        <div class="designer-btn-grid-4">
            <button type="button" data-border-style="solid" class="btn-border-style px-3 py-2 rounded-xl border border-dark-border text-xs font-bold text-white bg-brand-600 transition-all cursor-pointer"><?= htmlspecialchars(__('admin.modules.roles.designer_border_solid'), ENT_QUOTES, 'UTF-8') ?></button>
            <button type="button" data-border-style="dashed" class="btn-border-style px-3 py-2 rounded-xl border border-dark-border text-xs font-bold text-dark-muted hover:text-white transition-all cursor-pointer"><?= htmlspecialchars(__('admin.modules.roles.designer_border_dashed'), ENT_QUOTES, 'UTF-8') ?></button>
            <button type="button" data-border-style="double" class="btn-border-style px-3 py-2 rounded-xl border border-dark-border text-xs font-bold text-dark-muted hover:text-white transition-all cursor-pointer"><?= htmlspecialchars(__('admin.modules.roles.designer_border_double'), ENT_QUOTES, 'UTF-8') ?></button>
            <button type="button" data-border-style="glow" class="btn-border-style px-3 py-2 rounded-xl border border-dark-border text-xs font-bold text-dark-muted hover:text-white transition-all cursor-pointer"><?= htmlspecialchars(__('admin.modules.roles.designer_border_glow'), ENT_QUOTES, 'UTF-8') ?></button>
        </div>
    </div>
</div>
