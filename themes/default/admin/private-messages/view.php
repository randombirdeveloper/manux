<?php

declare(strict_types=1);
?>

<div class="space-y-6 max-w-4xl mx-auto">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-envelope-open-text text-brand-600"></i>
                <span><?= htmlspecialchars($pageTitle) ?></span>
            </h1>
        </div>
        <a href="<?= route('admin.private_messages') ?>" class="bg-dark-surface hover:bg-dark-elevated text-dark-muted hover:text-white text-xs font-semibold px-4 py-2 rounded-lg border border-dark-border transition-all flex items-center gap-2">
            <i class="fa-solid fa-arrow-left"></i>
            <span><?= htmlspecialchars(__('admin.common.back'), ENT_QUOTES, 'UTF-8') ?></span>
        </a>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-xl p-6 space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pb-4 border-b border-dark-border">
            <div>
                <span class="text-xs text-dark-muted block uppercase font-semibold"><?= htmlspecialchars(__('admin.modules.private_messages.sender'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="text-white font-bold"><?= htmlspecialchars($sender?->username ?? __('messages.unknown_user', ['id' => $message->sender_id])) ?></span>
            </div>
            <div>
                <span class="text-xs text-dark-muted block uppercase font-semibold"><?= htmlspecialchars(__('admin.modules.private_messages.sent_at'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="text-dark-muted font-mono text-sm"><?= htmlspecialchars($message->created_at ?? '') ?></span>
            </div>
        </div>

        <div>
            <span class="text-xs text-dark-muted block uppercase font-semibold mb-2"><?= htmlspecialchars(__('admin.modules.private_messages.content'), ENT_QUOTES, 'UTF-8') ?></span>
            <div class="p-4 bg-dark-bg rounded-lg border border-dark-border text-slate-200 text-sm whitespace-pre-wrap leading-relaxed">
                <?= htmlspecialchars((string)$message->message) ?>
            </div>
        </div>
    </div>
</div>
