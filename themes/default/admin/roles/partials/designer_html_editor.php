<?php

declare(strict_types=1);

?>

<div id="container-custom-html" class="<?= $badgeDesign->mode !== 'html' ? 'hidden' : '' ?> space-y-5">
    <div class="p-4 bg-dark-bg border border-dark-border rounded-2xl space-y-4">
        <div class="flex items-center justify-between border-b border-dark-border pb-3">
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-white flex items-center gap-2 m-0">
                    <i class="fa-solid fa-code text-brand-500"></i>
                    <span><?= htmlspecialchars(__('admin.modules.roles.designer_html_template'), ENT_QUOTES, 'UTF-8') ?></span>
                </label>
                <p class="text-[11px] text-dark-muted m-0 mt-0.5">
                    <?= htmlspecialchars(__('admin.modules.roles.designer_html_help'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
            <button type="button" id="btn-insert-placeholder" class="px-2.5 py-1 rounded-lg bg-brand-600/20 border border-brand-500/40 text-brand-400 text-[11px] font-mono font-bold hover:bg-brand-600 hover:text-white transition-all cursor-pointer" title="<?= htmlspecialchars(__('admin.modules.roles.designer_insert_placeholder'), ENT_QUOTES, 'UTF-8') ?>">
                + <?= htmlspecialchars('{role_name}', ENT_QUOTES, 'UTF-8') ?>
            </button>
        </div>

        <div class="space-y-2">
            <textarea id="input-raw-html" rows="6" class="w-full px-4 py-3 rounded-xl bg-dark-surface border border-dark-border text-emerald-400 font-mono text-xs focus:outline-none focus:border-brand-500 placeholder:text-dark-muted/60 transition-all" placeholder="<?= htmlspecialchars(__('admin.modules.roles.designer_html_placeholder'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($badgeDesign->rawHtml, ENT_QUOTES, 'UTF-8') ?></textarea>
        </div>

        <div class="p-3 bg-dark-surface border border-dark-border rounded-xl text-[11px] text-dark-muted space-y-1">
            <div class="font-bold text-white flex items-center gap-1.5">
                <i class="fa-solid fa-lightbulb text-amber-400"></i>
                <span><?= htmlspecialchars(__('admin.modules.roles.designer_syntax'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <p class="m-0 font-mono text-[10px]">
                • <code class="text-brand-400"><?= htmlspecialchars('{role_name}', ENT_QUOTES, 'UTF-8') ?></code> : <?= htmlspecialchars(__('admin.modules.roles.designer_syntax_role_name'), ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>
    </div>
</div>
