<?php

declare(strict_types=1);

$revertUrl = route('admin.post_revisions.revert', ['id' => $revision->id]);
$confirmRevert = sanitize(__('admin.modules.post_revisions.confirm_revert'));
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-code-compare"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.post_revisions.title')) ?> #<?= (int)$revision->id ?></span>
                </h1>
                <p class="admin-page-hero__subtitle">
                    <?= sanitize(__('admin.modules.post_revisions.post_id')) ?>: #<?= (int)$revision->post_id ?> &bull; 
                    <?= sanitize(__('admin.modules.post_revisions.editor')) ?>: <?= sanitize(__('messages.unknown_user', ['id' => (int)$revision->user_id])) ?> &bull; 
                    <?= sanitize((string)$revision->created_at) ?>
                </p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <form action="<?= $revertUrl ?>" method="POST" class="inline" data-confirm="<?= $confirmRevert ?>" <?= confirmation_dataset($revertUrl) ?>>
                <?= csrf_field() ?>
                <button type="submit" class="admin-btn admin-btn--primary">
                    <i class="fa-solid fa-rotate-left"></i>
                    <span><?= sanitize(__('admin.modules.post_revisions.revert')) ?></span>
                </button>
            </form>
            <a href="<?= route('admin.post_revisions') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.back')) ?></span>
            </a>
        </div>
    </div>

    <div class="admin-panel space-y-4">
        <h3 class="text-sm font-bold text-brand-400 m-0 flex items-center gap-2 border-b border-dark-border/60 pb-3">
            <i class="fa-solid fa-code-compare"></i>
            <span><?= sanitize(__('admin.modules.post_revisions.visual_diff')) ?></span>
        </h3>
        <?= $diffHtml ?? '' ?>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="admin-panel space-y-3">
            <h3 class="text-sm font-bold text-rose-400 m-0 flex items-center gap-2 border-b border-dark-border/60 pb-3">
                <i class="fa-solid fa-file-circle-minus"></i>
                <span><?= sanitize(__('admin.modules.post_revisions.old_content')) ?></span>
            </h3>
            <div class="p-4 bg-dark-bg/60 rounded-lg border border-dark-border/50 text-sm text-dark-muted font-mono whitespace-pre-wrap">
                <?= sanitize((string)$revision->old_content) ?>
            </div>
        </div>

        <div class="admin-panel space-y-3">
            <h3 class="text-sm font-bold text-emerald-400 m-0 flex items-center gap-2 border-b border-dark-border/60 pb-3">
                <i class="fa-solid fa-file-circle-plus"></i>
                <span><?= sanitize(__('admin.modules.post_revisions.new_content')) ?></span>
            </h3>
            <div class="p-4 bg-dark-bg/60 rounded-lg border border-dark-border/50 text-sm text-white font-mono whitespace-pre-wrap">
                <?= sanitize((string)$revision->new_content) ?>
            </div>
        </div>
    </div>
</div>
