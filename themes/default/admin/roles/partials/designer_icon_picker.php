<?php

declare(strict_types=1);

?>

<div id="tab-effects" class="designer-tab-content hidden space-y-5">
    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-2">
        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted flex items-center gap-2">
            <i class="fa-solid fa-icons text-brand-500"></i>
            <span><?= htmlspecialchars(__('admin.modules.roles.designer_badge_icon'), ENT_QUOTES, 'UTF-8') ?></span>
        </label>
        <div class="relative" id="custom-icon-select-wrapper">
            <select id="select-icon" class="hidden">
                <?php foreach ($icons as $val => $label): ?>
                    <option value="<?= htmlspecialchars($val, ENT_QUOTES, 'UTF-8') ?>" <?= $badgeDesign->icon === $val ? 'selected' : '' ?>>
                        <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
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
                        <i class="<?= htmlspecialchars($currentIcon, ENT_QUOTES, 'UTF-8') ?> text-brand-400 text-sm"></i>
                    <?php else: ?>
                        <i class="fa-solid fa-ban text-dark-muted text-sm"></i>
                    <?php endif; ?>
                    <span><?= htmlspecialchars($currentLabel, ENT_QUOTES, 'UTF-8') ?></span>
                </span>
                <i class="fa-solid fa-chevron-down text-dark-muted text-xs transition-transform" id="custom-icon-chevron"></i>
            </button>

            <div id="custom-icon-dropdown" class="absolute left-0 right-0 top-full mt-2 bg-dark-surface border border-dark-border rounded-xl shadow-2xl z-50 p-2 space-y-2 hidden">
                <div class="relative">
                    <input type="text" id="custom-icon-search" class="w-full pl-8 pr-3 py-1.5 rounded-lg bg-dark-bg border border-dark-border text-white text-xs font-medium focus:outline-none focus:border-brand-500 placeholder:text-dark-muted" placeholder="<?= htmlspecialchars(__('admin.modules.roles.designer_icon_search_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
                    <i class="fa-solid fa-magnifying-glass text-dark-muted text-xs absolute left-2.5 top-1/2 -translate-y-1/2"></i>
                </div>

                <div class="max-h-56 overflow-y-auto space-y-1 pr-1 custom-scrollbar" id="custom-icon-options-list">
                    <?php foreach ($icons as $val => $label): ?>
                        <?php
                        $iconClass = $val === '' ? 'fa-solid fa-ban text-dark-muted' : (str_contains($val, ' ') ? $val : 'fa-solid ' . $val . ' text-brand-400');
                        $isSelected = $badgeDesign->icon === $val;
                        ?>
                        <div class="custom-icon-option px-3 py-2 rounded-lg text-xs font-medium flex items-center justify-between cursor-pointer transition-colors <?= $isSelected ? 'bg-brand-600/30 text-white font-bold' : 'text-dark-muted hover:text-white hover:bg-dark-bg' ?>"
                             data-value="<?= htmlspecialchars($val, ENT_QUOTES, 'UTF-8') ?>"
                             data-label="<?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>"
                             data-icon-class="<?= htmlspecialchars($iconClass, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="flex items-center gap-3">
                                <i class="<?= htmlspecialchars($iconClass, ENT_QUOTES, 'UTF-8') ?> text-sm w-4 text-center"></i>
                                <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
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
            <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted mb-1"><?= htmlspecialchars(__('admin.modules.roles.designer_watermark'), ENT_QUOTES, 'UTF-8') ?></label>
            <input type="text" id="input-watermark" class="w-full px-3 py-2.5 rounded-xl bg-dark-surface border border-dark-border text-white text-xs font-mono" placeholder="<?= htmlspecialchars(__('admin.modules.roles.designer_watermark_placeholder'), ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($badgeDesign->watermarkText, ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div>
            <div class="flex items-center justify-between text-xs font-semibold text-dark-muted mb-2">
                <span><?= htmlspecialchars(__('admin.modules.roles.designer_watermark_opacity'), ENT_QUOTES, 'UTF-8') ?></span>
                <span id="label-watermark-opacity" class="font-mono text-white font-bold bg-dark-surface px-2 py-0.5 rounded-md border border-dark-border text-[11px]"><?= (int)($badgeDesign->watermarkOpacity * 100) ?>%</span>
            </div>
            <input type="range" id="input-watermark-opacity" min="0.05" max="0.8" step="0.05" value="<?= (float)$badgeDesign->watermarkOpacity ?>" class="designer-range-input">
        </div>
    </div>

    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-2">
        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted flex items-center gap-2">
            <i class="fa-solid fa-wand-magic text-purple-400"></i>
            <span><?= htmlspecialchars(__('admin.modules.roles.designer_effect'), ENT_QUOTES, 'UTF-8') ?></span>
        </label>
        <div class="relative">
            <select id="select-effect" class="w-full px-4 py-2.5 rounded-xl bg-dark-surface border border-dark-border text-white text-xs font-semibold appearance-none cursor-pointer focus:outline-none focus:border-brand-500">
                <option value="none" <?= $badgeDesign->effect === 'none' ? 'selected' : '' ?>><?= htmlspecialchars(__('admin.modules.roles.designer_effect_none'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="shimmer" <?= $badgeDesign->effect === 'shimmer' ? 'selected' : '' ?>><?= htmlspecialchars(__('admin.modules.roles.designer_effect_shimmer'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="glow" <?= $badgeDesign->effect === 'glow' ? 'selected' : '' ?>><?= htmlspecialchars(__('admin.modules.roles.designer_effect_glow'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="neon" <?= $badgeDesign->effect === 'neon' ? 'selected' : '' ?>><?= htmlspecialchars(__('admin.modules.roles.designer_effect_neon'), ENT_QUOTES, 'UTF-8') ?></option>
                <option value="sparkle" <?= $badgeDesign->effect === 'sparkle' ? 'selected' : '' ?>><?= htmlspecialchars(__('admin.modules.roles.designer_effect_sparkle'), ENT_QUOTES, 'UTF-8') ?></option>
            </select>
            <div class="absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none text-dark-muted">
                <i class="fa-solid fa-chevron-down text-xs"></i>
            </div>
        </div>
    </div>
</div>
