<?php

declare(strict_types=1);

?>

<div id="tab-effects" class="designer-tab-content hidden space-y-5">
    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-2">
        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted flex items-center gap-2">
            <i class="fa-solid fa-icons text-brand-500"></i>
            <span><?= sanitize(__('admin.modules.roles.designer_badge_icon')) ?></span>
        </label>
        <div class="relative" id="custom-icon-select-wrapper">
            <select id="select-icon" class="hidden">
                <?php foreach ($icons as $val => $label): ?>
                    <option value="<?= sanitize($val) ?>" <?= $badgeDesign->icon === $val ? 'selected' : '' ?>>
                        <?= sanitize($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="button" id="custom-icon-trigger" class="w-full px-4 py-2.5 rounded-xl bg-dark-surface border border-dark-border text-white text-xs font-semibold flex items-center justify-between cursor-pointer hover:border-brand-500 transition-all focus:outline-none shadow-sm">
                <span id="custom-icon-trigger-content" class="flex items-center gap-2.5">
                    <?php
                    $currentIcon = $badgeDesign->getIconClass();
                    $currentIconVal = $badgeDesign->icon;
                    $currentLabel = $icons[$currentIconVal] ?? __('admin.modules.roles.designer_no_icon');
                    ?>
                    <?php if (!empty($currentIconVal)): ?>
                        <i class="<?= sanitize($currentIcon) ?> text-brand-400 text-sm"></i>
                    <?php else: ?>
                        <i class="fa-solid fa-ban text-dark-muted text-sm"></i>
                    <?php endif; ?>
                    <span><?= sanitize($currentLabel) ?></span>
                </span>
                <i class="fa-solid fa-chevron-down text-dark-muted text-xs transition-transform" id="custom-icon-chevron"></i>
            </button>

            <div id="custom-icon-dropdown" class="absolute left-0 right-0 top-full mt-2 bg-dark-surface border border-dark-border rounded-xl shadow-2xl z-50 p-2 space-y-2 hidden">
                <div class="relative">
                    <input type="text" id="custom-icon-search" class="w-full pl-8 pr-3 py-1.5 rounded-lg bg-dark-bg border border-dark-border text-white text-xs font-medium focus:outline-none focus:border-brand-500 placeholder:text-dark-muted" placeholder="<?= sanitize(__('admin.modules.roles.designer_icon_search_placeholder')) ?>" aria-label="<?= sanitize(__('admin.modules.roles.designer_icon_search_placeholder')) ?>">
                    <i class="fa-solid fa-magnifying-glass text-dark-muted text-xs absolute left-2.5 top-1/2 -translate-y-1/2"></i>
                </div>

                <div class="max-h-56 overflow-y-auto space-y-1 pr-1 custom-scrollbar" id="custom-icon-options-list">
                    <?php foreach ($icons as $val => $label): ?>
                        <?php
                        $iconClass = $val === '' ? 'fa-solid fa-ban text-dark-muted' : (str_contains($val, ' ') ? $val : 'fa-solid ' . $val . ' text-brand-400');
                        $isSelected = $badgeDesign->icon === $val;
                        ?>
                        <div class="custom-icon-option px-3 py-2 rounded-lg text-xs font-medium flex items-center justify-between cursor-pointer transition-colors <?= $isSelected ? 'bg-brand-600/30 text-white font-bold' : 'text-dark-muted hover:text-white hover:bg-dark-bg' ?>"
                             data-value="<?= sanitize($val) ?>"
                             data-label="<?= sanitize($label) ?>"
                             data-icon-class="<?= sanitize($iconClass) ?>">
                            <div class="flex items-center gap-3">
                                <i class="<?= sanitize($iconClass) ?> text-sm w-4 text-center"></i>
                                <span><?= sanitize($label) ?></span>
                            </div>
                            <?php if ($isSelected): ?>
                                <i class="fa-solid fa-check text-brand-400 text-xs icon-option-check"></i>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-3">
        <div>
            <label for="input-watermark" class="block text-xs font-bold uppercase tracking-wider text-dark-muted mb-1"><?= sanitize(__('admin.modules.roles.designer_watermark')) ?></label>
            <input type="text" id="input-watermark" class="w-full px-3 py-2.5 rounded-xl bg-dark-surface border border-dark-border text-white text-xs font-mono" placeholder="<?= sanitize(__('admin.modules.roles.designer_watermark_placeholder')) ?>" value="<?= sanitize($badgeDesign->watermarkText) ?>" aria-label="<?= sanitize(__('admin.modules.roles.designer_watermark')) ?>">
        </div>
        <div>
            <div class="flex items-center justify-between text-xs font-semibold text-dark-muted mb-2">
                <label for="input-watermark-opacity" class="m-0 cursor-pointer"><?= sanitize(__('admin.modules.roles.designer_watermark_opacity')) ?></label>
                <span id="label-watermark-opacity" class="font-mono text-white font-bold bg-dark-surface px-2 py-0.5 rounded-md border border-dark-border text-[11px]"><?= (int)($badgeDesign->watermarkOpacity * 100) ?>%</span>
            </div>
            <input type="range" id="input-watermark-opacity" min="0.05" max="0.8" step="0.05" value="<?= (float)$badgeDesign->watermarkOpacity ?>" class="designer-range-input" aria-label="<?= sanitize(__('admin.modules.roles.designer_watermark_opacity')) ?>">
        </div>
    </div>

    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-2">
        <label for="select-effect" class="block text-xs font-bold uppercase tracking-wider text-dark-muted flex items-center gap-2">
            <i class="fa-solid fa-wand-magic text-purple-400"></i>
            <span><?= sanitize(__('admin.modules.roles.designer_effect')) ?></span>
        </label>
        <div class="admin-select-wrap">
            <select id="select-effect" class="admin-select" aria-label="<?= sanitize(__('admin.modules.roles.designer_effect')) ?>">
                <option value="none" <?= $badgeDesign->effect === 'none' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.roles.designer_effect_none')) ?></option>
                <option value="shimmer" <?= $badgeDesign->effect === 'shimmer' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.roles.designer_effect_shimmer')) ?></option>
                <option value="glow" <?= $badgeDesign->effect === 'glow' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.roles.designer_effect_glow')) ?></option>
                <option value="neon" <?= $badgeDesign->effect === 'neon' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.roles.designer_effect_neon')) ?></option>
                <option value="sparkle" <?= $badgeDesign->effect === 'sparkle' ? 'selected' : '' ?>><?= sanitize(__('admin.modules.roles.designer_effect_sparkle')) ?></option>
            </select>
            <span class="admin-select-chevron" aria-hidden="true">
                <i class="fa-solid fa-chevron-down"></i>
            </span>
        </div>
    </div>
</div>
