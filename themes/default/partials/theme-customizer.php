<?php

declare(strict_types=1);

?>
<button type="button" id="theme-customizer-toggle" data-theme-customizer-toggle aria-label="<?= htmlspecialchars(__('admin.theme_widget.title'), ENT_QUOTES, 'UTF-8') ?>" aria-expanded="false" aria-controls="theme-customizer-panel" title="<?= htmlspecialchars(__('admin.theme_widget.title'), ENT_QUOTES, 'UTF-8') ?>" class="theme-customizer-toggle">
    <i class="fa-solid fa-palette"></i>
</button>

<div id="theme-customizer-panel" data-theme-customizer-panel data-swal-error-title="<?= htmlspecialchars((string)__('messages.error.title'), ENT_QUOTES, 'UTF-8') ?>" role="dialog" aria-modal="false" aria-labelledby="theme-customizer-title" class="theme-customizer-panel hidden">
    <div class="theme-customizer-panel__header">
        <h3 id="theme-customizer-title" class="theme-customizer-panel__title">
            <i class="fa-solid fa-sliders text-primary"></i>
            <span><?= htmlspecialchars(__('admin.theme_widget.title'), ENT_QUOTES, 'UTF-8') ?></span>
        </h3>
        <button type="button" data-theme-customizer-close aria-label="<?= htmlspecialchars(__('admin.common.close'), ENT_QUOTES, 'UTF-8') ?>" class="theme-customizer-panel__close">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <div class="theme-customizer-section">
        <label class="theme-customizer-label"><?= htmlspecialchars(__('admin.theme_widget.appearance_mode'), ENT_QUOTES, 'UTF-8') ?></label>
        <div class="theme-customizer-grid-2">
            <button type="button" data-theme-mode="dark" aria-pressed="false" class="theme-mode-btn">
                <i class="fa-solid fa-moon text-primary"></i>
                <span><?= htmlspecialchars(__('admin.theme_widget.dark_mode'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
            <button type="button" data-theme-mode="light" aria-pressed="false" class="theme-mode-btn">
                <i class="fa-solid fa-sun text-warning"></i>
                <span><?= htmlspecialchars(__('admin.theme_widget.light_mode'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
        </div>
    </div>

    <div class="theme-customizer-section">
        <label class="theme-customizer-label"><?= htmlspecialchars(__('admin.theme_widget.accent_palette'), ENT_QUOTES, 'UTF-8') ?></label>
        <div class="theme-customizer-grid-5">
            <button type="button" data-theme-accent="crimson" aria-pressed="false" title="<?= htmlspecialchars(__('admin.theme_widget.crimson_red'), ENT_QUOTES, 'UTF-8') ?>" class="theme-accent-btn">
                <i class="fa-solid fa-check opacity-0 check-icon"></i>
            </button>
            <button type="button" data-theme-accent="emerald" aria-pressed="false" title="<?= htmlspecialchars(__('admin.theme_widget.emerald_green'), ENT_QUOTES, 'UTF-8') ?>" class="theme-accent-btn">
                <i class="fa-solid fa-check opacity-0 check-icon"></i>
            </button>
            <button type="button" data-theme-accent="indigo" aria-pressed="false" title="<?= htmlspecialchars(__('admin.theme_widget.indigo_blue'), ENT_QUOTES, 'UTF-8') ?>" class="theme-accent-btn">
                <i class="fa-solid fa-check opacity-0 check-icon"></i>
            </button>
            <button type="button" data-theme-accent="amber" aria-pressed="false" title="<?= htmlspecialchars(__('admin.theme_widget.amber_gold'), ENT_QUOTES, 'UTF-8') ?>" class="theme-accent-btn">
                <i class="fa-solid fa-check opacity-0 check-icon"></i>
            </button>
            <button type="button" data-theme-accent="cyan" aria-pressed="false" title="<?= htmlspecialchars(__('admin.theme_widget.cyber_blue'), ENT_QUOTES, 'UTF-8') ?>" class="theme-accent-btn">
                <i class="fa-solid fa-check opacity-0 check-icon"></i>
            </button>
        </div>
    </div>

    <div class="theme-customizer-panel__footer">
        <button type="button" data-theme-reset class="btn btn--ghost btn--sm">
            <i class="fa-solid fa-rotate-left text-[10px] mr-1"></i>
            <span><?= htmlspecialchars(__('admin.theme_widget.reset_default'), ENT_QUOTES, 'UTF-8') ?></span>
        </button>
    </div>
</div>
