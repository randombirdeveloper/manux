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
?>
<?php require dirname(__DIR__) . '/partials/breadcrumbs.php'; ?>

<div class="site-container py-6">
    <div class="forum-grid" data-live-thread="<?= (int)($thread->id ?? 0) ?>">
    <div class="forum-content">
        <div class="card p-6">
            <div class="flex items-center gap-3 flex-wrap mb-2">
                <?php if (!empty($thread->prefix_id)): ?>
                    <?php $prefixId = (int)$thread->prefix_id; require dirname(__DIR__) . '/partials/thread_prefix.php'; ?>
                <?php endif; ?>
                <h1 class="text-2xl font-bold text-white m-0 leading-tight"><?= htmlspecialchars($thread->title) ?></h1>
            </div>

            <div class="flex items-center gap-3 text-xs text-muted flex-wrap">
                <span class="badge badge--dark">
                    <i class="fa-solid fa-calendar mr-1"></i><?= htmlspecialchars((string)__('messages.created')) ?>: <?= htmlspecialchars(substr((string)$thread->created_at, 0, 10)) ?>
                </span>
                <span class="badge badge--dark">
                    <i class="fa-solid fa-eye mr-1"></i><?= htmlspecialchars((string)__('messages.views')) ?>: <?= (int)$thread->views ?>
                </span>
                <span class="badge badge--dark">
                    <i class="fa-solid fa-comments mr-1"></i><?= htmlspecialchars((string)__('messages.replies')) ?>: <?= (int)($totalReplies ?? (isset($thread->reply_count) ? $thread->reply_count : max(0, count($displayPosts) - 1))) ?>
                </span>
                <?php if (!empty($thread->is_locked)): ?>
                    <span class="badge badge--warning">
                        <i class="fa-solid fa-lock mr-1"></i><?= htmlspecialchars((string)__('admin.common.locked')) ?>
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($aiEnabled) && !empty($aiSummary)): ?>
            <div class="card p-5 border-l-4 border-l-primary bg-primary/5">
                <div class="flex items-center gap-2 mb-2 text-primary font-bold text-xs">
                    <i class="fa-solid fa-robot"></i>
                    <span><?= htmlspecialchars((string)__('threads.ai_summary_title')) ?></span>
                </div>
                <div class="text-xs text-muted leading-relaxed">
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
            <div class="card p-5 border-l-4 border-l-emerald-500 bg-emerald-500/10 shadow-md shadow-emerald-950/20 solution-card" id="solution-summary">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <div class="flex items-center gap-2 text-emerald-400 font-bold text-xs">
                        <i class="fa-solid fa-circle-check text-sm"></i>
                        <span><?= htmlspecialchars((string)__('threads.solution_badge')) ?></span>
                        <span class="text-dark-muted font-normal">&bull; <?= htmlspecialchars($solAuthor) ?></span>
                    </div>
                    <?php if ($solId > 0): ?>
                        <a href="<?= htmlspecialchars($solutionJumpUrl ?? '#post-' . $solId) ?>" class="text-xs text-emerald-400 hover:text-emerald-300 font-semibold flex items-center gap-1">
                            <span><?= htmlspecialchars((string)__('admin.common.view')) ?></span>
                            <i class="fa-solid fa-arrow-down text-[10px]"></i>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="text-xs text-dark-muted leading-relaxed">
                    <?= nl2br(htmlspecialchars(mb_substr($solContent, 0, 300))) ?><?= mb_strlen($solContent) > 300 ? '&hellip;' : '' ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="flex flex-col gap-4">
            <?php $postIndex = 1 + (int)($pagination['offset'] ?? 0); ?>
            <?php $postCount = count($displayPosts); ?>
            <?php foreach ($displayPosts as $idx => $post): ?>
                <?php require dirname(__DIR__) . '/partials/postbit.php'; ?>
                <?php if ($idx < $postCount - 1): ?>
                    <div class="h-px bg-white/5 my-1" aria-hidden="true"></div>
                <?php endif; ?>
                <?php $postIndex++; ?>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($pagination) && (int)($pagination['totalPages'] ?? 1) > 1): ?>
            <?php
            $curPage = (int)($pagination['page'] ?? 1);
            $totalPages = (int)($pagination['totalPages'] ?? 1);
            $threadBaseUrl = function_exists('route') ? route('threads.show', ['id' => $thread->id]) : url('/threads/' . $thread->id);
            ?>
            <nav class="flex items-center justify-center gap-2 py-4" aria-label="<?= htmlspecialchars((string)__('admin.nav.topics')) ?>">
                <?php if ($curPage > 1): ?>
                    <a href="<?= htmlspecialchars($threadBaseUrl . '?page=' . ($curPage - 1)) ?>" class="btn btn--sm btn--outline">
                        <i class="fa-solid fa-chevron-left mr-1"></i><?= htmlspecialchars((string)__('messages.previous')) ?>
                    </a>
                <?php endif; ?>

                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php if ($p === 1 || $p === $totalPages || abs($p - $curPage) <= 2): ?>
                        <a href="<?= htmlspecialchars($threadBaseUrl . '?page=' . $p) ?>" class="btn btn--sm <?= $p === $curPage ? 'btn--primary' : 'btn--outline' ?>">
                            <?= $p ?>
                        </a>
                    <?php elseif (abs($p - $curPage) === 3): ?>
                        <span class="text-xs text-muted px-1">&hellip;</span>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($curPage < $totalPages): ?>
                    <a href="<?= htmlspecialchars($threadBaseUrl . '?page=' . ($curPage + 1)) ?>" class="btn btn--sm btn--outline">
                        <?= htmlspecialchars((string)__('messages.next')) ?><i class="fa-solid fa-chevron-right ml-1"></i>
                    </a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>

        <?php if (empty($thread->is_locked)): ?>
            <div class="card p-6">
                <div class="flex items-center gap-2 mb-3">
                    <i class="fa-solid fa-reply text-primary"></i>
                    <h3 class="text-base font-bold text-white m-0"><?= htmlspecialchars((string)__('messages.leave_reply')) ?></h3>
                </div>
                <form action="<?= function_exists('route') ? route('posts.store', ['threadId' => $thread->id]) : "/threads/{$thread->id}/reply" ?>" method="POST" class="flex flex-col gap-4">
                    <?= csrf_field() ?>
                    <textarea name="content" rows="4" required placeholder="<?= htmlspecialchars((string)__('messages.write_your_reply')) ?>" class="form-textarea"></textarea>
                    <div class="flex items-center justify-between">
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
