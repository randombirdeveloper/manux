<?php

declare(strict_types=1);
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-clipboard-list"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize($pageTitle) ?></span>
                </h1>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.audit') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.back')) ?></span>
            </a>
        </div>
    </div>

    <div class="admin-panel space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pb-4 border-b border-dark-border">
            <div>
                <span class="text-xs text-dark-muted block uppercase font-semibold"><?= sanitize(__('admin.modules.audit.action')) ?></span>
                <span class="text-brand-400 font-bold uppercase"><?= sanitize($log->action) ?></span>
            </div>
            <div>
                <span class="text-xs text-dark-muted block uppercase font-semibold"><?= sanitize(__('admin.modules.audit.ip_address')) ?></span>
                <span class="text-white font-mono text-sm"><?= sanitize($log->ip_address) ?></span>
            </div>
            <div>
                <span class="text-xs text-dark-muted block uppercase font-semibold"><?= sanitize(__('admin.common.date')) ?></span>
                <span class="text-dark-muted font-mono text-sm"><?= sanitize($log->created_at) ?></span>
            </div>
        </div>

        <div>
            <span class="text-xs text-dark-muted block uppercase font-semibold mb-2"><?= sanitize(__('admin.modules.audit.json_changes')) ?></span>
            <pre class="p-4 bg-dark-bg rounded-lg border border-dark-border text-brand-300 text-xs font-mono whitespace-pre-wrap overflow-x-auto"><?= sanitize(json_encode($details, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
        </div>
    </div>
</div>
