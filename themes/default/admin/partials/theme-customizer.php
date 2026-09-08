<?php

declare(strict_types=1);

?>

<button type="button" id="theme-customizer-toggle" data-theme-customizer-toggle aria-label="<?= htmlspecialchars(__('admin.theme_widget.title'), ENT_QUOTES, 'UTF-8') ?>" aria-expanded="false" aria-controls="theme-customizer-panel" title="<?= htmlspecialchars(__('admin.theme_widget.title'), ENT_QUOTES, 'UTF-8') ?>" class="fixed bottom-6 right-6 z-50 w-12 h-12 rounded-2xl bg-brand-600 hover:bg-brand-700 text-white flex items-center justify-center text-xl transition-all hover:scale-110 active:scale-95 border border-brand-600/50">
    <i class="fa-solid fa-palette"></i>
</button>


<div id="theme-customizer-panel" data-theme-customizer-panel data-swal-error-title="<?= htmlspecialchars((string)__('messages.error.title'), ENT_QUOTES, 'UTF-8') ?>" role="dialog" aria-modal="false" aria-labelledby="theme-customizer-title" class="hidden fixed bottom-20 right-6 z-50 w-80 bg-dark-surface border border-dark-border rounded-2xl p-5 space-y-5">
    <div class="flex items-center justify-between border-b border-dark-border pb-3">
        <h3 id="theme-customizer-title" class="text-sm font-bold text-white uppercase tracking-wider flex items-center gap-2 m-0">
            <i class="fa-solid fa-sliders text-brand-600"></i>
            <span><?= htmlspecialchars(__('admin.theme_widget.title'), ENT_QUOTES, 'UTF-8') ?></span>
        </h3>
        <button type="button" data-theme-customizer-close aria-label="<?= htmlspecialchars(__('admin.common.close'), ENT_QUOTES, 'UTF-8') ?>" class="text-dark-muted hover:text-white text-sm p-1 transition-colors">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    
    <div class="space-y-2">
        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted"><?= htmlspecialchars(__('admin.theme_widget.appearance_mode'), ENT_QUOTES, 'UTF-8') ?></label>
        <div class="grid grid-cols-2 gap-2">
            <button type="button" data-theme-mode="dark" aria-pressed="false" class="px-3 py-2 rounded-xl border border-dark-border bg-dark-bg text-white text-xs font-semibold flex items-center justify-center gap-2 transition-all hover:border-brand-600/50">
                <i class="fa-solid fa-moon text-brand-500"></i>
                <span><?= htmlspecialchars(__('admin.theme_widget.dark_mode'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
            <button type="button" data-theme-mode="light" aria-pressed="false" class="px-3 py-2 rounded-xl border border-dark-border bg-dark-bg text-white text-xs font-semibold flex items-center justify-center gap-2 transition-all hover:border-brand-600/50">
                <i class="fa-solid fa-sun text-amber-500"></i>
                <span><?= htmlspecialchars(__('admin.theme_widget.light_mode'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
        </div>
    </div>

    <?php if (!empty($showNavMode)): ?>
    
    <div class="space-y-2">
        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted"><?= htmlspecialchars(__('admin.theme_widget.navigation_mode'), ENT_QUOTES, 'UTF-8') ?></label>
        <div class="grid grid-cols-2 gap-2">
            <button type="button" data-nav-mode="sidebar" aria-pressed="false" class="px-3 py-2 rounded-xl border border-dark-border bg-dark-bg text-white text-xs font-semibold flex items-center justify-center gap-2 transition-all hover:border-brand-600/50">
                <i class="fa-solid fa-table-columns text-brand-500"></i>
                <span><?= htmlspecialchars(__('admin.theme_widget.nav_sidebar'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
            <button type="button" data-nav-mode="header" aria-pressed="false" class="px-3 py-2 rounded-xl border border-dark-border bg-dark-bg text-white text-xs font-semibold flex items-center justify-center gap-2 transition-all hover:border-brand-600/50">
                <i class="fa-solid fa-window-maximize text-emerald-400"></i>
                <span><?= htmlspecialchars(__('admin.theme_widget.nav_header'), ENT_QUOTES, 'UTF-8') ?></span>
            </button>
        </div>
    </div>
    <?php endif; ?>

    
    <div class="space-y-2">
        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted"><?= htmlspecialchars(__('admin.theme_widget.accent_palette'), ENT_QUOTES, 'UTF-8') ?></label>
        <div class="grid grid-cols-5 gap-2">
            <button type="button" data-theme-accent="crimson" aria-pressed="false" title="<?= htmlspecialchars(__('admin.theme_widget.crimson_red'), ENT_QUOTES, 'UTF-8') ?>" class="h-9 rounded-xl bg-rose-600 border border-transparent hover:scale-105 transition-transform flex items-center justify-center text-white text-xs font-bold">
                <i class="fa-solid fa-check opacity-0 check-icon"></i>
            </button>
            <button type="button" data-theme-accent="emerald" aria-pressed="false" title="<?= htmlspecialchars(__('admin.theme_widget.emerald_green'), ENT_QUOTES, 'UTF-8') ?>" class="h-9 rounded-xl bg-emerald-600 border border-transparent hover:scale-105 transition-transform flex items-center justify-center text-white text-xs font-bold">
                <i class="fa-solid fa-check opacity-0 check-icon"></i>
            </button>
            <button type="button" data-theme-accent="indigo" aria-pressed="false" title="<?= htmlspecialchars(__('admin.theme_widget.indigo_blue'), ENT_QUOTES, 'UTF-8') ?>" class="h-9 rounded-xl bg-indigo-600 border border-transparent hover:scale-105 transition-transform flex items-center justify-center text-white text-xs font-bold">
                <i class="fa-solid fa-check opacity-0 check-icon"></i>
            </button>
            <button type="button" data-theme-accent="amber" aria-pressed="false" title="<?= htmlspecialchars(__('admin.theme_widget.amber_gold'), ENT_QUOTES, 'UTF-8') ?>" class="h-9 rounded-xl bg-amber-500 border border-transparent hover:scale-105 transition-transform flex items-center justify-center text-white text-xs font-bold">
                <i class="fa-solid fa-check opacity-0 check-icon"></i>
            </button>
            <button type="button" data-theme-accent="cyan" aria-pressed="false" title="<?= htmlspecialchars(__('admin.theme_widget.cyber_blue'), ENT_QUOTES, 'UTF-8') ?>" class="h-9 rounded-xl bg-cyan-500 border border-transparent hover:scale-105 transition-transform flex items-center justify-center text-white text-xs font-bold">
                <i class="fa-solid fa-check opacity-0 check-icon"></i>
            </button>
        </div>
    </div>

    
    <div class="pt-2 border-t border-dark-border flex justify-end">
        <button type="button" data-theme-reset class="text-xs text-dark-muted hover:text-white font-medium transition-colors flex items-center gap-1.5">
            <i class="fa-solid fa-rotate-left text-[10px]"></i>
            <span><?= htmlspecialchars(__('admin.theme_widget.reset_default'), ENT_QUOTES, 'UTF-8') ?></span>
        </button>
    </div>
</div>
