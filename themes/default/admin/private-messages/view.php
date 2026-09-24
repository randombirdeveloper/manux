<?php

declare(strict_types=1);
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-envelope-open-text"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize($pageTitle) ?></span>
                </h1>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.private_messages') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.back')) ?></span>
            </a>
        </div>
    </div>

    <div class="admin-panel space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pb-4 border-b border-dark-border">
            <div>
                <span class="text-xs text-dark-muted block uppercase font-semibold"><?= sanitize(__('admin.modules.private_messages.sender')) ?></span>
                <span class="text-white font-bold"><?= sanitize($sender?->username ?? __('messages.unknown_user', ['id' => $message->sender_id])) ?></span>
            </div>
            <div>
                <span class="text-xs text-dark-muted block uppercase font-semibold"><?= sanitize(__('admin.modules.private_messages.sent_at')) ?></span>
                <span class="text-dark-muted font-mono text-sm"><?= sanitize($message->created_at ?? '') ?></span>
            </div>
        </div>

        <div>
            <span class="text-xs text-dark-muted block uppercase font-semibold mb-2"><?= sanitize(__('admin.modules.private_messages.content')) ?></span>
            <div class="p-4 bg-dark-bg rounded-lg border border-dark-border text-slate-200 text-sm whitespace-pre-wrap leading-relaxed">
                <?= sanitize((string)$message->message) ?>
            </div>
        </div>
    </div>
</div>
