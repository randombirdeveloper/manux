<?php

declare(strict_types=1);

?>

<div class="role-designer-right bg-dark-bg border border-dark-border rounded-2xl p-5 space-y-5 flex flex-col justify-between shadow-inner">
    <div class="space-y-4">
        <div class="flex items-center justify-between border-b border-dark-border pb-2">
            <span class="text-xs font-bold uppercase tracking-wider text-dark-muted flex items-center gap-1.5">
                <i class="fa-solid fa-eye text-brand-500"></i>
                <span><?= sanitize(__('admin.modules.roles.designer_preview_title')) ?></span>
            </span>
            <span class="text-[10px] text-emerald-400 font-mono flex items-center gap-1">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-ping"></span>
                <span id="canvas-status-text"><?= sanitize(__('admin.modules.roles.designer_canvas_live')) ?></span>
            </span>
        </div>

        <div class="p-6 bg-dark-surface border border-dark-border rounded-xl flex items-center justify-center min-h-[140px] relative overflow-hidden select-none">
            <div id="preview-badge-canvas"
                 class="font-bold uppercase tracking-wider transition-all relative flex items-center gap-2 cursor-grab active:cursor-grabbing shadow-lg"
                 data-initial-style="<?= sanitize($badgeDesign->toCssInlineStyle()) ?>">
                
                <span id="preview-icon-el" class="inline-flex items-center justify-center transition-transform" data-pos-x="<?= (int)$badgeDesign->iconPosX ?>" data-pos-y="<?= (int)$badgeDesign->iconPosY ?>">
                    <i class="<?= sanitize($badgeDesign->getIconClass() ?: 'fa-solid fa-shield-halved') ?>"></i>
                </span>

                <span id="preview-text-el"><?= sanitize($badgeDesign->text ?: __('admin.modules.roles.designer_preview_badge_text')) ?></span>

                <span id="preview-watermark-el"
                      class="absolute pointer-events-none text-[9px] font-black uppercase tracking-widest text-white select-none transition-opacity"
                      data-watermark-opacity="<?= (float)$badgeDesign->watermarkOpacity ?>">
                    <?= sanitize($badgeDesign->watermarkText) ?>
                </span>
            </div>

            <div id="preview-html-canvas" class="hidden"></div>
        </div>

        <div class="space-y-3">
            <span class="text-[11px] font-bold text-dark-muted uppercase tracking-wider"><?= sanitize(__('admin.modules.roles.designer_contexts')) ?></span>
            
            <div class="p-3 bg-dark-surface border border-dark-border rounded-xl flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-brand-600/30 flex items-center justify-center text-brand-400 font-bold text-xs">
                    <i class="fa-solid fa-user"></i>
                </div>
                <div class="space-y-0.5">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-bold text-white"><?= sanitize(__('admin.modules.roles.designer_sample_name')) ?></span>
                        <div id="context-badge-1" class="font-bold uppercase" data-initial-style="<?= sanitize($badgeDesign->toCssInlineStyle()) ?>">
                            <?= sanitize($badgeDesign->text ?: __('admin.modules.roles.designer_preview_badge_text')) ?>
                        </div>
                        <div id="context-html-1" class="hidden"></div>
                    </div>
                    <span class="text-[10px] text-dark-muted"><?= sanitize(__('admin.modules.roles.designer_sample_meta')) ?></span>
                </div>
            </div>
        </div>
    </div>

    <div class="p-3 bg-brand-500/10 border border-brand-500/20 rounded-xl text-[11px] text-brand-300 flex items-center gap-2">
        <i class="fa-solid fa-circle-info text-brand-400 text-sm"></i>
        <span id="canvas-help-text"><?= sanitize(__('admin.modules.roles.designer_drag_help')) ?></span>
    </div>
</div>
