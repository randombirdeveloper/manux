<?php

declare(strict_types=1);

$post = $post ?? null;
$pendingRevision = $pendingRevision ?? null;
$liveRevision = $liveRevision ?? null;
$author = $author ?? null;

if ($post === null || $pendingRevision === null) {
    return;
}
?>
<div class="admin-content-shell">
    <div class="admin-page-header">
        <div class="admin-page-header__title">
            <h1><i class="fa-solid fa-code-compare text-indigo-400 mr-2"></i> <?= sanitize(__('blog.admin.review_article')) ?></h1>
            <span class="badge badge--warning"><?= sanitize(__('blog.author.status_review_pending')) ?></span>
        </div>
        <div class="admin-page-header__actions">
            <a href="<?= sanitize(route('admin.blog.overview')) ?>" class="btn btn--secondary btn--sm">
                <i class="fa-solid fa-arrow-left mr-1"></i> <?= sanitize(__('blog.common.back')) ?>
            </a>
        </div>
    </div>

    <div class="admin-grid-2col mb-6">
        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title"><?= sanitize(__('blog.common.author')) ?> & <?= sanitize(__('blog.author.revision')) ?></h2>
            </div>
            <div class="p-4 text-sm space-y-2">
                <div><strong><?= sanitize(__('blog.common.author')) ?>:</strong> <?= sanitize($author['username'] ?? __('blog.common.anonymous_author')) ?></div>
                <div><strong><?= sanitize(__('blog.author.revision')) ?>:</strong> <?= 'r' . $pendingRevision->getRevisionNumber() . ' (v' . $pendingRevision->getVersion() . ')' ?></div>
                <div><strong><?= sanitize(__('blog.common.date')) ?>:</strong> <?= date('d.m.Y H:i:s', strtotime($pendingRevision->getUpdatedAt())) ?></div>
                <div><strong><?= sanitize(__('blog.editor.heading')) ?>:</strong> <?= sanitize($pendingRevision->getTitle()) ?></div>
                <div><strong><?= sanitize(__('blog.admin.ai_status_label')) ?>:</strong>
                    <?php if ($pendingRevision->isAiGenerated()): ?>
                        <span class="badge badge--warning"><i class="fa-solid fa-robot mr-1"></i> <?= sanitize(__('blog.admin.col_ai')) ?></span>
                    <?php else: ?>
                        <span class="badge badge--secondary"><?= sanitize(__('blog.admin.human_badge')) ?></span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title"><?= sanitize(__('blog.author.actions')) ?></h2>
            </div>
            <div class="p-4 space-y-4">
                <form action="<?= sanitize(route('admin.blog.review.approve')) ?>" method="POST" class="space-y-3">
                    <input type="hidden" name="post_id" value="<?= $post->getId() ?>" />
                    <input type="hidden" name="revision_id" value="<?= $pendingRevision->getId() ?>" />
                    <div class="flex items-center space-x-2">
                        <input type="hidden" name="is_ai_generated" value="0" />
                        <label class="inline-flex items-center text-xs cursor-pointer">
                            <input type="checkbox" name="is_ai_generated" value="1" <?= $pendingRevision->isAiGenerated() ? 'checked' : '' ?> class="mr-2 rounded" />
                            <span><?= sanitize(__('blog.admin.is_ai_generated')) ?></span>
                        </label>
                    </div>
                    <button type="submit" class="btn btn--success w-full justify-center" data-confirm="<?= sanitize(__('blog.admin.approve')) ?>?">
                        <i class="fa-solid fa-check mr-2"></i> <?= sanitize(__('blog.admin.approve')) ?>
                    </button>
                </form>

                <form action="<?= sanitize(route('admin.blog.review.reject')) ?>" method="POST" class="space-y-3">
                    <input type="hidden" name="post_id" value="<?= $post->getId() ?>" />
                    <input type="hidden" name="revision_id" value="<?= $pendingRevision->getId() ?>" />
                    <div>
                        <label for="feedback_note" class="admin-form-label"><?= sanitize(__('blog.admin.feedback_note')) ?></label>
                        <textarea name="feedback_note" id="feedback_note" rows="3" required class="admin-form-textarea" placeholder="<?= sanitize(__('blog.admin.feedback_note')) ?>..."></textarea>
                    </div>
                    <button type="submit" class="btn btn--danger w-full justify-center">
                        <i class="fa-solid fa-xmark mr-2"></i> <?= sanitize(__('blog.admin.reject')) ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="admin-card">
        <div class="admin-card__header">
            <h2 class="admin-card__title"><i class="fa-solid fa-file-lines mr-2 text-indigo-400"></i> <?= sanitize(__('blog.admin.diff_viewer')) ?></h2>
        </div>
        <div class="p-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="p-4 rounded-xl border border-white/10 bg-white/5">
                    <h3 class="font-bold text-sm text-muted-foreground mb-3 pb-2 border-b border-white/10 flex justify-between items-center">
                        <span><?= $liveRevision ? sanitize(__('blog.author.status_published')) . ' (r' . $liveRevision->getRevisionNumber() . ')' : sanitize(__('blog.common.none')) ?></span>
                        <?php if ($liveRevision && $liveRevision->isAiGenerated()): ?>
                            <span class="badge badge--warning text-xs"><i class="fa-solid fa-robot mr-1"></i> <?= sanitize(__('blog.admin.col_ai')) ?></span>
                        <?php endif; ?>
                    </h3>
                    <?php if ($liveRevision): ?>
                        <div class="font-semibold mb-2"><?= sanitize($liveRevision->getTitle()) ?></div>
                        <div class="text-xs font-mono whitespace-pre-wrap text-muted-foreground/80 max-h-96 overflow-y-auto p-2 bg-black/30 rounded"><?= sanitize($liveRevision->getContent()) ?></div>
                    <?php else: ?>
                        <p class="text-xs text-muted-foreground"><?= sanitize(__('blog.author.status_draft')) ?> (<?= sanitize(__('blog.common.new')) ?>)</p>
                    <?php endif; ?>
                </div>

                <div class="p-4 rounded-xl border border-emerald-500/30 bg-emerald-500/5">
                    <h3 class="font-bold text-sm text-emerald-400 mb-3 pb-2 border-b border-emerald-500/20 flex justify-between items-center">
                        <span><?= sanitize(__('blog.author.status_review_pending')) . ' (r' . $pendingRevision->getRevisionNumber() . ')' ?></span>
                        <?php if ($pendingRevision->isAiGenerated()): ?>
                            <span class="badge badge--warning text-xs"><i class="fa-solid fa-robot mr-1"></i> <?= sanitize(__('blog.admin.col_ai')) ?></span>
                        <?php endif; ?>
                    </h3>
                    <div class="font-semibold mb-2 text-emerald-300"><?= sanitize($pendingRevision->getTitle()) ?></div>
                    <div class="text-xs font-mono whitespace-pre-wrap text-emerald-100 max-h-96 overflow-y-auto p-2 bg-black/30 rounded"><?= sanitize($pendingRevision->getContent()) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>
