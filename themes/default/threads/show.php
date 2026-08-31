<?php

declare(strict_types=1);

use App\Events\Hook;

$filteredThreadContent = class_exists(Hook::class)
    ? Hook::applyFilters('post.content.filter', $thread->content, ['viewer_reputation' => $_SESSION['reputation'] ?? 0, 'viewer_role_id' => $_SESSION['role_id'] ?? 2])
    : $thread->content;

$threadAttachmentsHtml = render_slot('thread.attachments', ['thread_id' => (int)($thread->id ?? 0)]);
?>
<div class="space-y-6 max-w-4xl mx-auto">
    <div class="card extracted-style-002dc26c478b p-6">
        <div class="flex items-center gap-3 flex-wrap mb-2">
            <?php if (!empty($thread->prefix_id)): ?>
                <span class="badge px-3 py-1 rounded-md text-xs font-bold bg-brand-600/20 text-brand-400 border border-brand-500/30">
                    <i class="fa-solid fa-tag mr-1"></i><?= htmlspecialchars((string)($thread->prefix_name ?? ('Prefix #' . $thread->prefix_id))) ?>
                </span>
            <?php endif; ?>
            <h1 class="text-2xl font-bold text-white m-0"><?= htmlspecialchars($thread->title) ?></h1>
        </div>

        <div class="extracted-style-1e348ef34618 flex items-center gap-3 text-xs text-dark-muted mb-4 border-b border-dark-border/60 pb-3">
            <span class="badge extracted-style-df45b62f7859 bg-dark-bg px-2.5 py-1 rounded-md border border-dark-border"><?= htmlspecialchars(__('messages.created'), ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($thread->created_at) ?></span>
            <span class="badge extracted-style-1972862e937e bg-dark-bg px-2.5 py-1 rounded-md border border-dark-border"><?= htmlspecialchars(__('messages.views'), ENT_QUOTES, 'UTF-8') ?>: <?= $thread->views ?></span>
            <?php if (!empty($thread->is_locked)): ?>
                <span class="badge bg-amber-500/10 text-amber-400 border border-amber-500/20 px-2.5 py-1 rounded-md font-semibold"><i class="fa-solid fa-lock mr-1"></i><?= htmlspecialchars(__('admin.common.locked'), ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>

        <div class="extracted-style-61b5c0746693 text-sm text-dark-muted leading-relaxed">
            <?= nl2br((string)$filteredThreadContent) ?>
        </div>

        <?php if ($threadAttachmentsHtml !== ''): ?>
            <?= $threadAttachmentsHtml ?>
        <?php endif; ?>
    </div>

    <div class="card extracted-style-002dc26c478b p-6 space-y-4">
        <h3 class="text-lg font-bold text-white border-b border-dark-border/60 pb-3 m-0">
            <?= htmlspecialchars(__('messages.replies'), ENT_QUOTES, 'UTF-8') ?> (<?= count($posts) ?>)
        </h3>
        <?php if (empty($posts)): ?>
            <p class="extracted-style-ec53afb161ad text-xs text-dark-muted"><?= htmlspecialchars(__('messages.no_replies_yet'), ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($posts as $post): ?>
                    <?php
                    $filteredPostContent = class_exists(Hook::class)
                        ? Hook::applyFilters('post.content.filter', $post->content, ['viewer_reputation' => $_SESSION['reputation'] ?? 0, 'viewer_role_id' => $_SESSION['role_id'] ?? 2])
                        : $post->content;
                    $postAttachmentsHtml = render_slot('post.attachments', ['post_id' => (int)($post->id ?? 0)]);
                    ?>
                    <div class="extracted-style-ecec27930918 p-4 rounded-xl bg-dark-surface border border-dark-border/60 space-y-2">
                        <div class="text-sm text-dark-muted leading-relaxed">
                            <?= nl2br((string)$filteredPostContent) ?>
                        </div>
                        <?php if ($postAttachmentsHtml !== ''): ?>
                            <?= $postAttachmentsHtml ?>
                        <?php endif; ?>
                        <div class="text-[11px] text-dark-muted font-mono pt-2 border-t border-dark-border/30">
                            <?= htmlspecialchars($post->created_at) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if (empty($thread->is_locked)): ?>
    <div class="card p-6 space-y-4">
        <h4 class="text-base font-bold text-white m-0"><?= htmlspecialchars(__('messages.leave_reply'), ENT_QUOTES, 'UTF-8') ?></h4>
        <form action="<?= function_exists('route') ? route('posts.store', ['threadId' => $thread->id]) : "/threads/{$thread->id}/reply" ?>" method="POST" class="space-y-4">
            <div class="extracted-style-726cf47beb6f">
                <textarea name="content" rows="4" required placeholder="<?= htmlspecialchars(__('messages.write_your_reply'), ENT_QUOTES, 'UTF-8') ?>" class="w-full rounded-xl bg-dark-bg border border-dark-border p-3 text-sm text-white focus:border-brand-500 focus:outline-none transition-colors"></textarea>
            </div>
            <button type="submit" class="btn bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-5 py-2.5 rounded-xl transition-all shadow-lg shadow-brand-600/20"><?= htmlspecialchars(__('messages.submit'), ENT_QUOTES, 'UTF-8') ?></button>
        </form>
    </div>
    <?php endif; ?>
</div>

