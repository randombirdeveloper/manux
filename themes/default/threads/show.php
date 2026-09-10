<?php

declare(strict_types=1);

$postbitOrientation = (string)($postbitOrientation ?? 'horizontal');

$displayPosts = $posts ?? [];
if (empty($displayPosts) && isset($thread) && ($pagination['page'] ?? 1) === 1) {
    $displayPosts = [(object)[
        'id' => 0,
        'thread_id' => $thread->id,
        'user_id' => $thread->user_id,
        'author_name' => $thread->author_name ?? $thread->username ?? __('admin.common.admin_user'),
        'author_avatar' => $thread->author_avatar ?? $thread->avatar ?? '',
        'content' => $thread->content,
        'created_at' => $thread->created_at,
        'is_solution' => false,
    ]];
}

$solutionPost = $solutionPost ?? null;
if ($solutionPost === null) {
    foreach ($displayPosts as $p) {
        if (!empty($p->is_solution) || (is_array($p) && !empty($p['is_solution']))) {
            $solutionPost = $p;
            break;
        }
    }
}

$currentUserId = current_user_id() ?? 0;
$threadUrl = function_exists('route') ? route('threads.show', ['id' => $thread->id]) : url('/threads/' . $thread->id);
?>
<?php require dirname(__DIR__) . '/partials/breadcrumbs.php'; ?>

<div class="site-container py-6">
    <div class="forum-grid" data-live-thread="<?= (int)($thread->id ?? 0) ?>">
    <div class="forum-content">
        <div class="thread-header-card mb-4">
            <div class="thread-header-top">
                <div class="thread-header-badges">
                    <?php if (!empty($thread->prefix_id)): ?>
                        <?php $prefixId = (int)$thread->prefix_id; require dirname(__DIR__) . '/partials/thread_prefix.php'; ?>
                    <?php endif; ?>
                    <?php if (!empty($thread->is_pinned)): ?>
                        <span class="badge badge--primary text-xs">
                            <i class="fa-solid fa-thumbtack mr-1"></i><?= htmlspecialchars((string)__('messages.pinned')) ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($solutionPost !== null || !empty($thread->is_solved)): ?>
                        <span class="badge badge--success text-xs">
                            <i class="fa-solid fa-check mr-1"></i><?= htmlspecialchars((string)__('threads.solution_badge')) ?>
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($thread->is_locked)): ?>
                        <span class="badge badge--warning text-xs">
                            <i class="fa-solid fa-lock mr-1"></i><?= htmlspecialchars((string)__('theme.thread.locked')) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="thread-header-actions">
                    <button type="button" class="btn btn--ghost btn--sm" data-action="share" data-url="<?= htmlspecialchars($threadUrl) ?>" title="<?= htmlspecialchars((string)__('theme.thread.share')) ?>" aria-label="<?= htmlspecialchars((string)__('theme.thread.share')) ?>">
                        <i class="fa-solid fa-share-nodes mr-1"></i>
                        <span><?= htmlspecialchars((string)__('theme.thread.share')) ?></span>
                    </button>
                    <?php if (empty($thread->is_locked)): ?>
                        <a href="#reply-editor" class="btn btn--primary btn--sm">
                            <i class="fa-solid fa-reply mr-1"></i>
                            <span><?= htmlspecialchars((string)__('messages.leave_reply')) ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <h1 class="thread-header-title"><?= htmlspecialchars($thread->title) ?></h1>

            <div class="thread-header-meta">
                <span class="thread-header-meta__item">
                    <i class="fa-regular fa-calendar text-primary"></i>
                    <span><?= htmlspecialchars(substr((string)$thread->created_at, 0, 10)) ?></span>
                </span>
                <span class="text-dim">&bull;</span>
                <span class="thread-header-meta__item">
                    <i class="fa-regular fa-eye text-primary"></i>
                    <span><?= number_format((int)$thread->views) ?> <?= htmlspecialchars((string)__('messages.views')) ?></span>
                </span>
                <span class="text-dim">&bull;</span>
                <span class="thread-header-meta__item">
                    <i class="fa-regular fa-comments text-primary"></i>
                    <span><?= number_format((int)($totalReplies ?? (isset($thread->reply_count) ? $thread->reply_count : max(0, count($displayPosts) - 1)))) ?> <?= htmlspecialchars((string)__('messages.replies')) ?></span>
                </span>
            </div>
        </div>

        <?php if (!empty($aiEnabled) && !empty($aiSummary)): ?>
            <div class="ai-summary-card mb-4">
                <div class="ai-summary-card__header">
                    <i class="fa-solid fa-robot"></i>
                    <span><?= htmlspecialchars((string)__('threads.ai_summary_title')) ?></span>
                </div>
                <div class="ai-summary-card__body">
                    <?= nl2br(htmlspecialchars((string)($aiSummary->summary ?? ''))) ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($solutionPost !== null): ?>
            <?php
            $solAuthor = (string)(is_object($solutionPost) ? ($solutionPost->author_name ?? ($solutionPost->username ?? __('admin.common.admin_user'))) : ($solutionPost['author_name'] ?? ($solutionPost['username'] ?? __('admin.common.admin_user'))));
            $solContent = (string)(is_object($solutionPost) ? ($solutionPost->content ?? '') : ($solutionPost['content'] ?? ''));
            $solId = (int)(is_object($solutionPost) ? ($solutionPost->id ?? 0) : ($solutionPost['id'] ?? 0));
            ?>
            <div class="solution-summary-card mb-4" id="solution-summary">
                <div class="solution-summary-card__header">
                    <div class="solution-summary-card__badge">
                        <i class="fa-solid fa-circle-check"></i>
                        <span><?= htmlspecialchars((string)__('threads.solution_badge')) ?></span>
                        <span class="text-dim">&bull; <?= htmlspecialchars($solAuthor) ?></span>
                    </div>
                    <?php if ($solId > 0): ?>
                        <a href="<?= htmlspecialchars($solutionJumpUrl ?? '#post-' . $solId) ?>" class="solution-summary-card__link">
                            <span><?= htmlspecialchars((string)__('admin.common.view')) ?></span>
                            <i class="fa-solid fa-arrow-down text-[10px]"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="solution-summary-card__body">
                    <?= nl2br(htmlspecialchars(mb_substr($solContent, 0, 300))) ?><?= mb_strlen($solContent) > 300 ? '&hellip;' : '' ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="posts-stream">
            <?php $postIndex = 1 + (int)($pagination['offset'] ?? 0); ?>
            <?php $postCount = count($displayPosts); ?>
            <?php foreach ($displayPosts as $idx => $post): ?>
                <?php require dirname(__DIR__) . '/partials/postbit.php'; ?>
                <?php if ($idx < $postCount - 1): ?>
                    <div class="postbit-divider" aria-hidden="true"></div>
                <?php endif; ?>
                <?php $postIndex++; ?>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($pagination) && (int)($pagination['totalPages'] ?? 1) > 1): ?>
            <?php
            $curPage = (int)($pagination['page'] ?? 1);
            $totalPages = (int)($pagination['totalPages'] ?? 1);
            $baseUrl = $threadUrl;
            $queryArgs = [];
            require dirname(__DIR__) . '/partials/pagination.php';
            ?>
        <?php endif; ?>

        <?php if (empty($thread->is_locked)): ?>
            <div class="reply-card" id="reply-editor">
                <div class="reply-card__header">
                    <i class="fa-solid fa-reply reply-card__icon"></i>
                    <h3 class="reply-card__title"><?= htmlspecialchars((string)__('messages.leave_reply')) ?></h3>
                </div>
                <form id="reply-form" action="<?= function_exists('route') ? route('posts.store', ['threadId' => $thread->id]) : "/threads/{$thread->id}/reply" ?>" method="POST" class="reply-card__form">
                    <?= csrf_field() ?>
                    <div class="reply-toolbar">
                        <button type="button" class="reply-toolbar__btn" data-format="bold" title="<?= htmlspecialchars((string)__('threads.bold')) ?>" aria-label="<?= htmlspecialchars((string)__('threads.bold')) ?>"><i class="fa-solid fa-bold"></i></button>
                        <button type="button" class="reply-toolbar__btn" data-format="italic" title="<?= htmlspecialchars((string)__('threads.italic')) ?>" aria-label="<?= htmlspecialchars((string)__('threads.italic')) ?>"><i class="fa-solid fa-italic"></i></button>
                        <button type="button" class="reply-toolbar__btn" data-format="code" title="<?= htmlspecialchars((string)__('threads.code')) ?>" aria-label="<?= htmlspecialchars((string)__('threads.code')) ?>"><i class="fa-solid fa-code"></i></button>
                        <button type="button" class="reply-toolbar__btn" data-format="link" title="<?= htmlspecialchars((string)__('threads.link')) ?>" aria-label="<?= htmlspecialchars((string)__('threads.link')) ?>"><i class="fa-solid fa-link"></i></button>
                        <button type="button" class="reply-toolbar__btn" data-format="quote" title="<?= htmlspecialchars((string)__('threads.quote')) ?>" aria-label="<?= htmlspecialchars((string)__('threads.quote')) ?>"><i class="fa-solid fa-quote-left"></i></button>
                    </div>
                    <textarea name="content" id="thread-reply-textarea" rows="4" required placeholder="<?= htmlspecialchars((string)__('messages.write_your_reply')) ?>" class="form-textarea"></textarea>
                    <div class="reply-card__footer">
                        <button type="submit" class="btn btn--primary">
                            <i class="fa-solid fa-paper-plane mr-1"></i><?= htmlspecialchars((string)__('messages.submit')) ?>
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <?php require dirname(__DIR__) . '/partials/sidebar.php'; ?>
</div>
</div>
