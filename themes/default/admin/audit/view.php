<?php

declare(strict_types=1);
?>

<div class="space-y-6 max-w-4xl mx-auto">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-clipboard-list text-brand-600"></i>
                <span><?= htmlspecialchars($pageTitle) ?></span>
            </h1>
        </div>
        <a href="<?= route('admin.audit') ?>" class="bg-dark-surface hover:bg-dark-elevated text-dark-muted hover:text-white text-xs font-semibold px-4 py-2 rounded-lg border border-dark-border transition-all flex items-center gap-2">
            <i class="fa-solid fa-arrow-left"></i>
            <span><?= htmlspecialchars(__('admin.common.back'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-xl p-6 space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pb-4 border-b border-dark-border">
            <div>
                <span class="text-xs text-dark-muted block uppercase font-semibold"><?= htmlspecialchars(__('admin.modules.audit.action'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="text-brand-400 font-bold uppercase"><?= htmlspecialchars($log->action) ?></span>
            </div>
            <div>
                <span class="text-xs text-dark-muted block uppercase font-semibold"><?= htmlspecialchars(__('admin.modules.audit.ip_address'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="text-white font-mono text-sm"><?= htmlspecialchars($log->ip_address) ?></span>
            </div>
            <div>
                <span class="text-xs text-dark-muted block uppercase font-semibold"><?= htmlspecialchars(__('admin.common.date'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="text-dark-muted font-mono text-sm"><?= htmlspecialchars($log->created_at) ?></span>
            </div>
        </div>

        <div>
            <span class="text-xs text-dark-muted block uppercase font-semibold mb-2"><?= htmlspecialchars(__('admin.modules.audit.json_changes'), ENT_QUOTES, 'UTF-8') ?></span>
            <pre class="p-4 bg-dark-bg rounded-lg border border-dark-border text-brand-300 text-xs font-mono whitespace-pre-wrap overflow-x-auto"><?= htmlspecialchars(json_encode($details, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
        </div>
    </div>
</div>
