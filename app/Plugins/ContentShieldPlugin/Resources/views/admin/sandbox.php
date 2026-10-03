<?php

declare(strict_types=1);
?>
<div class="admin-page-container max-w-4xl mx-auto flex flex-col gap-6">
    <div class="flex items-center justify-between flex-wrap gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-flask-vial text-amber-400"></i>
                <span><?= sanitize((string)__('content_shield.sandbox_title')) ?></span>
            </h1>
            <p class="text-xs text-muted mt-1"><?= sanitize((string)__('content_shield.sandbox_desc')) ?></p>
        </div>
        <a href="<?= sanitize(route('admin.content_shield.index')) ?>" class="btn btn--outline btn--sm">
            <i class="fa-solid fa-arrow-left text-xs mr-1.5"></i>
            <span><?= sanitize((string)__('content_shield.back_to_dashboard')) ?></span>
        </a>
    </div>

    <form id="shield-sandbox-form" class="card p-6 rounded-2xl border border-white/10 bg-surface-elevated flex flex-col gap-4">
        <div class="form-group flex flex-col gap-1.5">
            <label for="shield-sandbox-input" class="text-xs font-semibold text-white flex items-center justify-between">
                <span><?= sanitize((string)__('content_shield.sandbox_input_label')) ?></span>
                <span class="text-[11px] text-muted font-normal"><?= sanitize((string)__('content_shield.sandbox_live_notice')) ?></span>
            </label>
            <textarea id="shield-sandbox-input" rows="3" placeholder="<?= htmlspecialchars((string)__('content_shield.sandbox_placeholder'), ENT_QUOTES, 'UTF-8') ?>" class="form-textarea w-full text-sm leading-relaxed"></textarea>
        </div>
        <div class="flex items-center justify-between flex-wrap gap-2">
            <span class="text-xs text-muted"><?= sanitize((string)__('content_shield.sandbox_hint')) ?></span>
            <button type="submit" class="btn btn--primary btn--sm inline-flex items-center gap-2">
                <i class="fa-solid fa-bolt text-xs text-amber-300"></i>
                <span><?= sanitize((string)__('content_shield.sandbox_analyze_btn')) ?></span>
            </button>
        </div>
    </form>

    <div id="shield-sandbox-results" class="content-shield-sandbox-box flex flex-col gap-5 transition-opacity">
        <h3 class="text-sm font-semibold text-white m-0 pb-3 border-b border-white/10 flex items-center gap-2">
            <i class="fa-solid fa-microchip text-xs text-cyan-400"></i>
            <span><?= sanitize((string)__('content_shield.sandbox_analysis_results')) ?></span>
        </h3>

        <div class="flex flex-col gap-2">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider"><?= sanitize((string)__('content_shield.sandbox_step_normalized')) ?>:</span>
            <div id="sandbox-step-normalized" class="p-3 rounded-xl bg-white/[0.03] border border-white/10 text-xs font-mono text-cyan-300">
                -
            </div>
        </div>

        <div class="flex flex-col gap-2">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider"><?= sanitize((string)__('content_shield.sandbox_step_rules')) ?>:</span>
            <div id="sandbox-step-rules" class="flex flex-wrap gap-2">
                <span class="text-xs text-muted">-</span>
            </div>
        </div>

        <div class="flex flex-col gap-2">
            <div class="flex items-center justify-between text-xs font-semibold">
                <span class="text-muted uppercase tracking-wider"><?= sanitize((string)__('content_shield.sandbox_step_score')) ?>:</span>
                <span id="sandbox-step-score-text" class="text-white font-mono"><?= sanitize((string)__('content_shield.sandbox_initial_score')) ?></span>
            </div>
            <div class="content-shield-score-bar-bg">
                <div id="sandbox-step-score-fill" class="content-shield-score-bar-fill"></div>
            </div>
        </div>

        <div class="flex flex-col gap-2 pt-2 border-t border-white/10">
            <span class="text-xs font-semibold text-muted uppercase tracking-wider"><?= sanitize((string)__('content_shield.sandbox_step_preview')) ?>:</span>
            <div id="sandbox-step-preview">
                <div class="p-4 rounded-xl border border-white/10 bg-white/[0.02] text-xs text-muted text-center">
                    <?= sanitize((string)__('content_shield.sandbox_waiting_input')) ?>
                </div>
            </div>
        </div>
    </div>
</div>
