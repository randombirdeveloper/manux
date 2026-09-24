<?php

declare(strict_types=1);

?>

<button type="button" id="theme-customizer-toggle" data-theme-customizer-toggle aria-label="<?= sanitize(__('admin.theme_widget.title')) ?>" aria-expanded="false" aria-controls="theme-customizer-panel" title="<?= sanitize(__('admin.theme_widget.title')) ?>" class="hidden">
    <i class="fa-solid fa-palette"></i>
</button>

<div id="theme-customizer-panel" data-theme-customizer-panel data-swal-error-title="<?= sanitize((string)__('messages.error.title')) ?>" role="dialog" aria-modal="false" aria-labelledby="theme-customizer-title" hidden class="admin-theme-panel admin-panel">
    <div class="admin-theme-panel__header">
        <h3 id="theme-customizer-title" class="admin-theme-panel__title">
            <i class="fa-solid fa-sliders admin-theme-panel__title-icon"></i>
            <span><?= sanitize(__('admin.theme_widget.title')) ?></span>
        </h3>
        <button type="button" data-theme-customizer-close aria-label="<?= sanitize(__('admin.common.close')) ?>" class="admin-theme-panel__close">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    
    <div class="admin-theme-panel__section">
        <label class="admin-theme-panel__label"><?= sanitize(__('admin.theme_widget.appearance_mode')) ?></label>
        <div class="admin-theme-panel__choice-grid">
            <button type="button" data-theme-mode="dark" aria-pressed="false" class="admin-theme-panel__choice">
                <i class="fa-solid fa-moon"></i>
                <span><?= sanitize(__('admin.theme_widget.dark_mode')) ?></span>
            </button>
            <button type="button" data-theme-mode="light" aria-pressed="false" class="admin-theme-panel__choice">
                <i class="fa-solid fa-sun"></i>
                <span><?= sanitize(__('admin.theme_widget.light_mode')) ?></span>
            </button>
        </div>
    </div>

    <?php if (!empty($showNavMode)): ?>
    
    <div class="admin-theme-panel__section">
        <label class="admin-theme-panel__label"><?= sanitize(__('admin.theme_widget.navigation_mode')) ?></label>
        <div class="admin-theme-panel__choice-grid">
            <button type="button" data-nav-mode="sidebar" aria-pressed="false" class="admin-theme-panel__choice">
                <i class="fa-solid fa-table-columns"></i>
                <span><?= sanitize(__('admin.theme_widget.nav_sidebar')) ?></span>
            </button>
            <button type="button" data-nav-mode="header" aria-pressed="false" class="admin-theme-panel__choice">
                <i class="fa-solid fa-window-maximize"></i>
                <span><?= sanitize(__('admin.theme_widget.nav_header')) ?></span>
            </button>
        </div>
    </div>
    <?php endif; ?>

    
    <div class="admin-theme-panel__section">
        <label class="admin-theme-panel__label"><?= sanitize(__('admin.theme_widget.accent_palette')) ?></label>
        <div class="admin-theme-panel__accent-grid">
            <button type="button" data-theme-accent="crimson" aria-pressed="false" title="<?= sanitize(__('admin.theme_widget.crimson_red')) ?>" class="admin-theme-panel__accent">
                <i class="fa-solid fa-check check-icon"></i>
            </button>
            <button type="button" data-theme-accent="emerald" aria-pressed="false" title="<?= sanitize(__('admin.theme_widget.emerald_green')) ?>" class="admin-theme-panel__accent">
                <i class="fa-solid fa-check check-icon"></i>
            </button>
            <button type="button" data-theme-accent="indigo" aria-pressed="false" title="<?= sanitize(__('admin.theme_widget.indigo_blue')) ?>" class="admin-theme-panel__accent">
                <i class="fa-solid fa-check check-icon"></i>
            </button>
            <button type="button" data-theme-accent="amber" aria-pressed="false" title="<?= sanitize(__('admin.theme_widget.amber_gold')) ?>" class="admin-theme-panel__accent">
                <i class="fa-solid fa-check check-icon"></i>
            </button>
            <button type="button" data-theme-accent="cyan" aria-pressed="false" title="<?= sanitize(__('admin.theme_widget.cyber_blue')) ?>" class="admin-theme-panel__accent">
                <i class="fa-solid fa-check check-icon"></i>
            </button>
        </div>
    </div>

    
    <div class="admin-theme-panel__footer">
        <button type="button" data-theme-reset class="admin-btn admin-btn-ghost">
            <i class="fa-solid fa-rotate-left"></i>
            <span><?= sanitize(__('admin.theme_widget.reset_default')) ?></span>
        </button>
    </div>
</div>
