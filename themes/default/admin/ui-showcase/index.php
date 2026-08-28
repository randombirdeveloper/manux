<?php

declare(strict_types=1);

?>
<div class="space-y-6">
    
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-palette text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.ui_showcase.title'), ENT_QUOTES, 'UTF-8') ?></span>
            </h1>
            <p class="text-xs text-dark-muted m-0 mt-1"><?= htmlspecialchars(__('admin.modules.ui_showcase.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    </div>

    
    <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md space-y-4">
        <h3 class="text-sm font-bold text-white uppercase tracking-wider m-0 flex items-center gap-2 border-b border-dark-border pb-3">
            <i class="fa-solid fa-toggle-on text-brand-600"></i>
            <span><?= htmlspecialchars(__('admin.modules.ui_showcase.buttons_title'), ENT_QUOTES, 'UTF-8') ?></span>
        </h3>
        <div class="flex flex-wrap items-center gap-3 pt-2">
            <button class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-4 py-2 rounded-full shadow-lg shadow-brand-600/30 transition-all"><?= htmlspecialchars(__('admin.modules.ui_showcase.primary_button'), ENT_QUOTES, 'UTF-8') ?></button>
            <button class="bg-dark-bg border border-dark-border text-white font-semibold text-xs px-4 py-2 rounded-full hover:bg-dark-hover transition-all"><?= htmlspecialchars(__('admin.modules.ui_showcase.secondary_button'), ENT_QUOTES, 'UTF-8') ?></button>
            <button class="border border-brand-600/60 text-brand-500 font-semibold text-xs px-4 py-2 rounded-full hover:bg-brand-600 hover:text-white transition-all"><?= htmlspecialchars(__('admin.modules.ui_showcase.outline_button'), ENT_QUOTES, 'UTF-8') ?></button>
            <button class="text-dark-muted hover:text-white font-semibold text-xs px-4 py-2 rounded-full hover:bg-dark-hover transition-all"><?= htmlspecialchars(__('admin.modules.ui_showcase.ghost_button'), ENT_QUOTES, 'UTF-8') ?></button>
            <button class="bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs px-4 py-2 rounded-full shadow-lg shadow-rose-600/30 transition-all"><?= htmlspecialchars(__('admin.modules.ui_showcase.danger_button'), ENT_QUOTES, 'UTF-8') ?></button>
            <button class="bg-brand-600 text-white font-semibold text-[11px] px-3 py-1.5 rounded-full"><?= htmlspecialchars(__('admin.modules.ui_showcase.small'), ENT_QUOTES, 'UTF-8') ?></button>
            <button class="bg-brand-600 text-white font-semibold text-sm px-6 py-3 rounded-full shadow-xl shadow-brand-600/30"><?= htmlspecialchars(__('admin.modules.ui_showcase.large'), ENT_QUOTES, 'UTF-8') ?></button>
        </div>
    </div>

    
    <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md space-y-4">
        <div class="border-b border-dark-border pb-3 flex items-center justify-between">
            <h3 class="text-sm font-bold text-white uppercase tracking-wider m-0 flex items-center gap-2">
                <i class="fa-solid fa-sliders text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.ui_showcase.form_builder_title'), ENT_QUOTES, 'UTF-8') ?></span>
            </h3>
            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-brand-600/15 text-brand-500 uppercase font-mono">App\Form\FormBuilder</span>
        </div>
        <div class="pt-2">
            <?php if (isset($demoForm) && $demoForm instanceof \App\Form\FormBuilder): ?>
                <?= $demoForm->render() ?>
            <?php endif; ?>
        </div>
    </div>

    
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-bold text-white uppercase tracking-wider m-0 flex items-center gap-2">
                <i class="fa-solid fa-table text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.ui_showcase.table_builder_title'), ENT_QUOTES, 'UTF-8') ?></span>
            </h3>
            <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-brand-600/15 text-brand-500 uppercase font-mono">App\Table\TableBuilder</span>
        </div>
        <?php if (isset($demoTable) && $demoTable instanceof \App\Table\TableBuilder): ?>
            <?= $demoTable->render() ?>
        <?php endif; ?>
    </div>

    
    <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md space-y-4">
        <h3 class="text-sm font-bold text-white uppercase tracking-wider m-0 flex items-center gap-2 border-b border-dark-border pb-3">
            <i class="fa-solid fa-bell text-brand-600"></i>
            <span><?= htmlspecialchars(__('admin.modules.ui_showcase.badges_alerts_title'), ENT_QUOTES, 'UTF-8') ?></span>
        </h3>
        
        <div class="flex flex-wrap items-center gap-3 pt-2">
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-brand-600/15 text-brand-500 border border-brand-600/30"><?= htmlspecialchars(__('admin.modules.ui_showcase.primary_button'), ENT_QUOTES, 'UTF-8') ?></span>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30"><?= htmlspecialchars(__('admin.common.active'), ENT_QUOTES, 'UTF-8') ?></span>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-500/15 text-amber-400 border border-amber-500/30"><?= htmlspecialchars(__('admin.common.pending'), ENT_QUOTES, 'UTF-8') ?></span>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-500/15 text-rose-400 border border-rose-500/30"><?= htmlspecialchars(__('admin.modules.ui_showcase.danger_button'), ENT_QUOTES, 'UTF-8') ?></span>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-cyan-500/15 text-cyan-400 border border-cyan-500/30"><?= htmlspecialchars(__('admin.common.inspect'), ENT_QUOTES, 'UTF-8') ?></span>
        </div>

        <div class="space-y-3 pt-3">
            <div class="p-4 bg-emerald-500/15 border border-emerald-500/30 rounded-xl text-emerald-400 text-xs font-semibold flex items-center gap-3">
                <i class="fa-solid fa-circle-check text-base"></i>
                <span><?= htmlspecialchars(__('admin.modules.ui_showcase.success_op'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="p-4 bg-amber-500/15 border border-amber-500/30 rounded-xl text-amber-400 text-xs font-semibold flex items-center gap-3">
                <i class="fa-solid fa-triangle-exclamation text-base"></i>
                <span><?= htmlspecialchars(__('admin.modules.ui_showcase.warning_review'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="p-4 bg-rose-500/15 border border-rose-500/30 rounded-xl text-rose-400 text-xs font-semibold flex items-center gap-3">
                <i class="fa-solid fa-circle-xmark text-base"></i>
                <span><?= htmlspecialchars(__('admin.modules.ui_showcase.error_unexpected'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>
    </div>

    
    <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md space-y-4">
        <h3 class="text-sm font-bold text-white uppercase tracking-wider m-0 flex items-center gap-2 border-b border-dark-border pb-3">
            <i class="fa-solid fa-layer-group text-brand-600"></i>
            <span><?= htmlspecialchars(__('admin.modules.ui_showcase.accordions_title'), ENT_QUOTES, 'UTF-8') ?></span>
        </h3>
        
        <div class="space-y-3 pt-2">
            <div class="border border-dark-border rounded-xl overflow-hidden bg-dark-bg/40">
                <div class="accordion-header p-4 flex items-center justify-between cursor-pointer border-b border-dark-border hover:bg-dark-hover/50 transition-colors">
                    <span class="text-xs font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-folder text-brand-600"></i> <?= htmlspecialchars(__('admin.modules.ui_showcase.perm_group_1'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <i class="fa-solid fa-chevron-down text-xs text-dark-muted"></i>
                </div>
                <div class="p-4 text-xs text-dark-muted">
                    <?= htmlspecialchars(__('admin.modules.ui_showcase.accordion_demo_1'), ENT_QUOTES, 'UTF-8') ?>
                </div>
            </div>

            <div class="border border-dark-border rounded-xl overflow-hidden bg-dark-bg/40">
                <div class="accordion-header p-4 flex items-center justify-between cursor-pointer border-b border-dark-border hover:bg-dark-hover/50 transition-colors">
                    <span class="text-xs font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-folder text-brand-600"></i> <?= htmlspecialchars(__('admin.modules.ui_showcase.perm_group_2'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <i class="fa-solid fa-chevron-down text-xs text-dark-muted"></i>
                </div>
                <div class="p-4 text-xs text-dark-muted">
                    <?= htmlspecialchars(__('admin.modules.ui_showcase.accordion_demo_2'), ENT_QUOTES, 'UTF-8') ?>
                </div>
            </div>
        </div>
    </div>
</div>
