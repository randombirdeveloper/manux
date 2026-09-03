<?php

declare(strict_types=1);

$revertUrl = route('admin.post_revisions.revert', ['id' => $revision->id]);
$confirmRevert = htmlspecialchars(__('admin.modules.post_revisions.confirm_revert'), ENT_QUOTES, 'UTF-8');
?>

<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-code-compare text-brand-600"></i>
                <span><?= htmlspecialchars(__('admin.modules.post_revisions.title'), ENT_QUOTES, 'UTF-8') ?> #<?= (int)$revision->id ?></span>
            </h1>
            <p class="text-xs text-dark-muted mt-1 m-0">
                <?= htmlspecialchars(__('admin.modules.post_revisions.post_id'), ENT_QUOTES, 'UTF-8') ?>: #<?= (int)$revision->post_id ?> &bull; 
                <?= htmlspecialchars(__('admin.modules.post_revisions.editor'), ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars(__('messages.unknown_user', ['id' => (int)$revision->user_id]), ENT_QUOTES, 'UTF-8') ?> &bull; 
                <?= htmlspecialchars((string)$revision->created_at, ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>
        <div class="flex items-center gap-3">
            <form action="<?= $revertUrl ?>" method="POST" class="inline" data-confirm="<?= $confirmRevert ?>" <?= confirmation_dataset($revertUrl) ?>>
                <?= csrf_field() ?>
                <button type="submit" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-5 py-2.5 rounded-full flex items-center gap-2 transition-all cursor-pointer border-0 shadow-md shadow-brand-600/30">
                    <i class="fa-solid fa-rotate-left"></i>
                    <span><?= htmlspecialchars(__('admin.modules.post_revisions.revert'), ENT_QUOTES, 'UTF-8') ?></span>
                </button>
            </form>
            <a href="<?= route('admin.post_revisions') ?>" class="px-4 py-2 rounded-xl text-xs font-bold bg-dark-surface border border-dark-border text-dark-muted hover:text-white transition-all flex items-center gap-2 no-underline">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= htmlspecialchars(__('admin.common.back'), ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md space-y-4">
        <h3 class="text-sm font-bold text-brand-400 m-0 flex items-center gap-2 border-b border-dark-border/60 pb-3">
            <i class="fa-solid fa-code-compare"></i>
            <span><?= htmlspecialchars(__('admin.modules.post_revisions.visual_diff'), ENT_QUOTES, 'UTF-8') ?></span>
        </h3>
        <?= $diffHtml ?? '' ?>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md space-y-3">
            <h3 class="text-sm font-bold text-rose-400 m-0 flex items-center gap-2 border-b border-dark-border/60 pb-3">
                <i class="fa-solid fa-file-circle-minus"></i>
                <span><?= htmlspecialchars(__('admin.modules.post_revisions.old_content'), ENT_QUOTES, 'UTF-8') ?></span>
            </h3>
            <div class="p-4 bg-dark-bg/60 rounded-lg border border-dark-border/50 text-sm text-dark-muted font-mono whitespace-pre-wrap">
                <?= htmlspecialchars((string)$revision->old_content, ENT_QUOTES, 'UTF-8') ?>
            </div>
        </div>

        <div class="bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md space-y-3">
            <h3 class="text-sm font-bold text-emerald-400 m-0 flex items-center gap-2 border-b border-dark-border/60 pb-3">
                <i class="fa-solid fa-file-circle-plus"></i>
                <span><?= htmlspecialchars(__('admin.modules.post_revisions.new_content'), ENT_QUOTES, 'UTF-8') ?></span>
            </h3>
            <div class="p-4 bg-dark-bg/60 rounded-lg border border-dark-border/50 text-sm text-white font-mono whitespace-pre-wrap">
                <?= htmlspecialchars((string)$revision->new_content, ENT_QUOTES, 'UTF-8') ?>
            </div>
        </div>
    </div>
</div>
