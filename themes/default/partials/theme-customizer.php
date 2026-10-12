<?php

declare(strict_types=1);

$isSidebarLayoutActive = isset($shellModel)
    ? $shellModel->isSidebarLayout
    : (isset($isSidebarLayout) ? (bool)$isSidebarLayout : false);
$activeCommunityPos = isset($_COOKIE['community_layout_position']) && in_array($_COOKIE['community_layout_position'], ['side', 'bottom'], true)
    ? $_COOKIE['community_layout_position']
    : 'side';
$activeFontPreset = isset($headModel) && isset($headModel->fontPreset)
    ? $headModel->fontPreset
    : (isset($_COOKIE['theme_font_preset']) && in_array($_COOKIE['theme_font_preset'], ['modern', 'jakarta', 'editorial'], true)
        ? $_COOKIE['theme_font_preset']
        : 'modern');
$isDataSaverActive = function_exists('plugin_active') && plugin_active('data_saver');
?>
<button type="button" id="theme-customizer-toggle" data-theme-customizer-toggle aria-label="<?= sanitize(__('admin.theme_widget.title')) ?>" aria-expanded="false" aria-controls="theme-customizer-panel" title="<?= sanitize(__('admin.theme_widget.title')) ?>" class="theme-customizer-toggle">
    <i class="fa-solid fa-palette"></i>
</button>

<div id="theme-customizer-panel" data-theme-customizer-panel data-swal-error-title="<?= sanitize((string)__('messages.error.title')) ?>" role="dialog" aria-modal="true" aria-labelledby="theme-customizer-title" class="theme-customizer-panel hidden">
    <div class="theme-customizer-panel__header">
        <h3 id="theme-customizer-title" class="theme-customizer-panel__title">
            <i class="fa-solid fa-sliders text-primary"></i>
            <span><?= sanitize(__('admin.theme_widget.title')) ?></span>
        </h3>
        <button type="button" data-theme-customizer-close aria-label="<?= sanitize(__('admin.common.close')) ?>" class="theme-customizer-panel__close">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <div class="theme-customizer-tabs" role="tablist" aria-label="<?= sanitize(__('theme.customizer.tabs_label')) ?>">
        <button type="button" role="tab" id="tab-btn-colors" aria-selected="true" aria-controls="tab-pane-colors" class="theme-customizer-tab active" data-tab-target="colors" aria-label="<?= sanitize(__('theme.customizer.tab_colors')) ?>" title="<?= sanitize(__('theme.customizer.tab_colors')) ?>">
            <i class="fa-solid fa-palette" aria-hidden="true"></i>
        </button>
        <button type="button" role="tab" id="tab-btn-layout" aria-selected="false" aria-controls="tab-pane-layout" class="theme-customizer-tab" data-tab-target="layout" tabindex="-1" aria-label="<?= sanitize(__('theme.customizer.tab_layout')) ?>" title="<?= sanitize(__('theme.customizer.tab_layout')) ?>">
            <i class="fa-solid fa-table-columns" aria-hidden="true"></i>
        </button>
        <?php if ($isDataSaverActive): ?>
        <button type="button" role="tab" id="tab-btn-optimization" aria-selected="false" aria-controls="tab-pane-optimization" class="theme-customizer-tab" data-tab-target="optimization" tabindex="-1" aria-label="<?= sanitize(__('theme.customizer.tab_optimization')) ?>" title="<?= sanitize(__('theme.customizer.tab_optimization')) ?>">
            <i class="fa-solid fa-battery-half" aria-hidden="true"></i>
        </button>
        <?php endif; ?>
    </div>

    <div id="tab-pane-colors" role="tabpanel" aria-labelledby="tab-btn-colors" class="theme-customizer-tab-pane active" data-tab-pane="colors">
        <div class="theme-customizer-section">
            <label class="theme-customizer-label"><?= sanitize(__('admin.theme_widget.appearance_mode')) ?></label>
            <div class="theme-customizer-grid-4">
                <button type="button" data-theme-mode="midnight" aria-pressed="false" class="theme-mode-btn">
                    <i class="fa-solid fa-moon text-primary"></i>
                    <span><?= sanitize(__('admin.theme_widget.midnight_mode')) ?></span>
                </button>
                <button type="button" data-theme-mode="dark" aria-pressed="false" class="theme-mode-btn">
                    <i class="fa-solid fa-cloud text-secondary"></i>
                    <span><?= sanitize(__('admin.theme_widget.gray_mode')) ?></span>
                </button>
                <button type="button" data-theme-mode="light" aria-pressed="false" class="theme-mode-btn">
                    <i class="fa-solid fa-sun text-warning"></i>
                    <span><?= sanitize(__('admin.theme_widget.light_mode')) ?></span>
                </button>
                <button type="button" data-theme-mode="ocean" aria-pressed="false" class="theme-mode-btn">
                    <i class="fa-solid fa-cloud-rain text-info"></i>
                    <span><?= sanitize(__('admin.theme_widget.ocean_mode')) ?></span>
                </button>
            </div>
        </div>

        <div class="theme-customizer-section">
            <label class="theme-customizer-label"><?= sanitize(__('admin.theme_widget.accent_palette')) ?></label>
            <div class="theme-customizer-grid-5">
                <button type="button" data-theme-accent="crimson" aria-pressed="false" title="<?= sanitize(__('admin.theme_widget.crimson_red')) ?>" class="theme-accent-btn">
                    <i class="fa-solid fa-check opacity-0 check-icon"></i>
                </button>
                <button type="button" data-theme-accent="emerald" aria-pressed="false" title="<?= sanitize(__('admin.theme_widget.emerald_green')) ?>" class="theme-accent-btn">
                    <i class="fa-solid fa-check opacity-0 check-icon"></i>
                </button>
                <button type="button" data-theme-accent="indigo" aria-pressed="false" title="<?= sanitize(__('admin.theme_widget.indigo_blue')) ?>" class="theme-accent-btn">
                    <i class="fa-solid fa-check opacity-0 check-icon"></i>
                </button>
                <button type="button" data-theme-accent="amber" aria-pressed="false" title="<?= sanitize(__('admin.theme_widget.amber_gold')) ?>" class="theme-accent-btn">
                    <i class="fa-solid fa-check opacity-0 check-icon"></i>
                </button>
                <button type="button" data-theme-accent="cyan" aria-pressed="false" title="<?= sanitize(__('admin.theme_widget.cyber_blue')) ?>" class="theme-accent-btn">
                    <i class="fa-solid fa-check opacity-0 check-icon"></i>
                </button>
            </div>
        </div>

        <div class="theme-customizer-section">
            <label class="theme-customizer-label"><?= sanitize(__('theme.customizer.font_preset_title')) ?></label>
            <div class="theme-customizer-grid-3">
                <button type="button" data-font-preset="modern" aria-pressed="<?= $activeFontPreset === 'modern' ? 'true' : 'false' ?>" class="theme-font-btn <?= $activeFontPreset === 'modern' ? 'active' : '' ?>">
                    <span class="theme-font-btn__icon" aria-hidden="true"><?= sanitize(__('theme.customizer.font_preview_sample')) ?></span>
                    <span class="theme-font-btn__label"><?= sanitize(__('theme.customizer.font_preset_modern')) ?></span>
                </button>
                <button type="button" data-font-preset="jakarta" aria-pressed="<?= $activeFontPreset === 'jakarta' ? 'true' : 'false' ?>" class="theme-font-btn <?= $activeFontPreset === 'jakarta' ? 'active' : '' ?>">
                    <span class="theme-font-btn__icon" aria-hidden="true"><?= sanitize(__('theme.customizer.font_preview_sample')) ?></span>
                    <span class="theme-font-btn__label"><?= sanitize(__('theme.customizer.font_preset_jakarta')) ?></span>
                </button>
                <button type="button" data-font-preset="editorial" aria-pressed="<?= $activeFontPreset === 'editorial' ? 'true' : 'false' ?>" class="theme-font-btn <?= $activeFontPreset === 'editorial' ? 'active' : '' ?>">
                    <span class="theme-font-btn__icon" aria-hidden="true"><?= sanitize(__('theme.customizer.font_preview_sample')) ?></span>
                    <span class="theme-font-btn__label"><?= sanitize(__('theme.customizer.font_preset_editorial')) ?></span>
                </button>
            </div>
        </div>
    </div>

    <div id="tab-pane-layout" role="tabpanel" aria-labelledby="tab-btn-layout" class="theme-customizer-tab-pane hidden" data-tab-pane="layout">
        <div class="theme-customizer-section">
            <label class="theme-customizer-label"><?= sanitize(__('theme.layout_selector.title')) ?></label>
            <div class="theme-customizer-grid-2">
                <button type="button" data-theme-layout="classic" aria-pressed="<?= $isSidebarLayoutActive ? 'false' : 'true' ?>" class="theme-mode-btn">
                    <i class="fa-solid fa-window-maximize text-primary"></i>
                    <span><?= sanitize(__('theme.layout_selector.classic_title')) ?></span>
                </button>
                <button type="button" data-theme-layout="sidebar" aria-pressed="<?= $isSidebarLayoutActive ? 'true' : 'false' ?>" class="theme-mode-btn">
                    <i class="fa-solid fa-table-columns text-primary"></i>
                    <span><?= sanitize(__('theme.layout_selector.sidebar_title')) ?></span>
                </button>
            </div>
        </div>

        <div class="theme-customizer-section">
            <label class="theme-customizer-label"><?= sanitize(__('theme.customizer.community_position_title')) ?></label>
            <div class="theme-customizer-grid-2">
                <button type="button" data-community-position="side" aria-pressed="<?= $activeCommunityPos === 'side' ? 'true' : 'false' ?>" class="theme-mode-btn">
                    <i class="fa-solid fa-table-columns text-primary"></i>
                    <span><?= sanitize(__('theme.customizer.community_position_side')) ?></span>
                </button>
                <button type="button" data-community-position="bottom" aria-pressed="<?= $activeCommunityPos === 'bottom' ? 'true' : 'false' ?>" class="theme-mode-btn">
                    <i class="fa-solid fa-grip-lines text-primary"></i>
                    <span><?= sanitize(__('theme.customizer.community_position_bottom')) ?></span>
                </button>
            </div>
        </div>
    </div>

    <?php if ($isDataSaverActive): ?>
    <div id="tab-pane-optimization" role="tabpanel" aria-labelledby="tab-btn-optimization" class="theme-customizer-tab-pane hidden" data-tab-pane="optimization">
        <div class="theme-customizer-section">
            <?php \App\Core\FileLoader::include(\App\Core\Path::themePartial('default', 'data-saver-control.php'), ['controlId' => 'customizer-ds']); ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="theme-customizer-panel__footer">
        <button type="button" data-theme-reset class="btn btn--ghost btn--sm">
            <i class="fa-solid fa-rotate-left text-[10px] mr-1"></i>
            <span><?= sanitize(__('admin.theme_widget.reset_default')) ?></span>
        </button>
    </div>
</div>
