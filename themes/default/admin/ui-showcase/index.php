<?php

declare(strict_types=1);

?>
<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-palette"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.ui_showcase.title')) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle"><?= sanitize(__('admin.modules.ui_showcase.subtitle')) ?></p>
            </div>
        </div>
    </div>

    <div class="admin-panel space-y-4">
        <h3 class="text-sm font-bold text-white uppercase tracking-wider m-0 flex items-center gap-2 border-b border-dark-border pb-3">
            <i class="fa-solid fa-toggle-on text-brand-600"></i>
            <span><?= sanitize(__('admin.modules.ui_showcase.buttons_title')) ?></span>
        </h3>
        <div class="flex flex-wrap items-center gap-3 pt-2">
            <button type="button" class="admin-btn admin-btn--primary"><?= sanitize(__('admin.modules.ui_showcase.primary_button')) ?></button>
            <button type="button" class="admin-btn admin-btn--secondary"><?= sanitize(__('admin.modules.ui_showcase.secondary_button')) ?></button>
            <button type="button" class="admin-btn border-brand-500 text-brand-400"><?= sanitize(__('admin.modules.ui_showcase.outline_button')) ?></button>
            <button type="button" class="admin-btn text-dark-muted"><?= sanitize(__('admin.modules.ui_showcase.ghost_button')) ?></button>
            <button type="button" class="admin-btn bg-rose-600 text-white"><?= sanitize(__('admin.modules.ui_showcase.danger_button')) ?></button>
        </div>
    </div>

    <div class="admin-panel space-y-4">
        <div class="border-b border-dark-border pb-3 flex items-center justify-between">
            <h3 class="text-sm font-bold text-white uppercase tracking-wider m-0 flex items-center gap-2">
                <i class="fa-solid fa-sliders text-brand-600"></i>
                <span><?= sanitize(__('admin.modules.ui_showcase.form_builder_title')) ?></span>
            </h3>
            <span class="badge badge--neutral">App\Form\FormBuilder</span>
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
                <span><?= sanitize(__('admin.modules.ui_showcase.table_builder_title')) ?></span>
            </h3>
            <span class="badge badge--neutral">App\Table\TableBuilder</span>
        </div>
        <?php if (isset($demoTable) && $demoTable instanceof \App\Table\TableBuilder): ?>
            <?= $demoTable->render() ?>
        <?php endif; ?>
    </div>

    <div class="admin-panel space-y-4">
        <h3 class="text-sm font-bold text-white uppercase tracking-wider m-0 flex items-center gap-2 border-b border-dark-border pb-3">
            <i class="fa-solid fa-bell text-brand-600"></i>
            <span><?= sanitize(__('admin.modules.ui_showcase.badges_alerts_title')) ?></span>
        </h3>
        
        <div class="flex flex-wrap items-center gap-3 pt-2">
            <span class="badge badge--primary"><?= sanitize(__('admin.modules.ui_showcase.primary_button')) ?></span>
            <span class="badge badge--success"><?= sanitize(__('admin.common.active')) ?></span>
            <span class="badge badge--warning"><?= sanitize(__('admin.common.pending')) ?></span>
            <span class="badge badge--danger"><?= sanitize(__('admin.modules.ui_showcase.danger_button')) ?></span>
            <span class="badge badge--info"><?= sanitize(__('admin.common.inspect')) ?></span>
        </div>

        <div class="space-y-3 pt-3">
            <div class="p-4 bg-emerald-500/15 border border-emerald-500/30 rounded-xl text-emerald-400 text-xs font-semibold flex items-center gap-3">
                <i class="fa-solid fa-circle-check text-base"></i>
                <span><?= sanitize(__('admin.modules.ui_showcase.success_op')) ?></span>
            </div>
            <div class="p-4 bg-amber-500/15 border border-amber-500/30 rounded-xl text-amber-400 text-xs font-semibold flex items-center gap-3">
                <i class="fa-solid fa-triangle-exclamation text-base"></i>
                <span><?= sanitize(__('admin.modules.ui_showcase.warning_review')) ?></span>
            </div>
            <div class="p-4 bg-rose-500/15 border border-rose-500/30 rounded-xl text-rose-400 text-xs font-semibold flex items-center gap-3">
                <i class="fa-solid fa-circle-xmark text-base"></i>
                <span><?= sanitize(__('admin.modules.ui_showcase.error_unexpected')) ?></span>
            </div>
        </div>
    </div>

    <div class="admin-panel space-y-4">
        <h3 class="text-sm font-bold text-white uppercase tracking-wider m-0 flex items-center gap-2 border-b border-dark-border pb-3">
            <i class="fa-solid fa-layer-group text-brand-600"></i>
            <span><?= sanitize(__('admin.modules.ui_showcase.accordions_title')) ?></span>
        </h3>
        
        <div class="space-y-3 pt-2">
            <div class="border border-dark-border rounded-xl overflow-hidden bg-dark-bg/40">
                <div class="accordion-header p-4 flex items-center justify-between cursor-pointer border-b border-dark-border hover:bg-dark-hover/50 transition-colors">
                    <span class="text-xs font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-folder text-brand-600"></i> <?= sanitize(__('admin.modules.ui_showcase.perm_group_1')) ?>
                    </span>
                    <i class="fa-solid fa-chevron-down text-xs text-dark-muted"></i>
                </div>
                <div class="p-4 text-xs text-dark-muted">
                    <?= sanitize(__('admin.modules.ui_showcase.accordion_demo_1')) ?>
                </div>
            </div>

            <div class="border border-dark-border rounded-xl overflow-hidden bg-dark-bg/40">
                <div class="accordion-header p-4 flex items-center justify-between cursor-pointer border-b border-dark-border hover:bg-dark-hover/50 transition-colors">
                    <span class="text-xs font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-folder text-brand-600"></i> <?= sanitize(__('admin.modules.ui_showcase.perm_group_2')) ?>
                    </span>
                    <i class="fa-solid fa-chevron-down text-xs text-dark-muted"></i>
                </div>
                <div class="p-4 text-xs text-dark-muted">
                    <?= sanitize(__('admin.modules.ui_showcase.accordion_demo_2')) ?>
                </div>
            </div>
        </div>
    </div>
</div>
