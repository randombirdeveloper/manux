<?php

declare(strict_types=1);

?>
<?php foreach ($threads as $thread): ?>
    <?php
    $threadId = (int)$thread->id;
    $authorName = (string)($thread->author_name ?? ($thread->username ?? __('admin.common.admin_user')));
    $authorAvatar = (string)($thread->author_avatar ?? ($thread->avatar ?? ''));
    $initials = mb_strtoupper(mb_substr($authorName !== '' ? $authorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
    $createdAt = substr((string)$thread->created_at, 0, 10);
    $views = (int)$thread->views;
    $replyCount = (int)($thread->reply_count ?? ($thread->posts_count ?? 0));
    $threadUrl = route('threads.show', ['id' => $threadId]);
    $isPinned = !empty($thread->is_pinned);
    $isLocked = !empty($thread->is_locked);
    $isSolved = !empty($thread->is_solved) || !empty($thread->has_solution);
    ?>
    <div class="thread-row <?= $isPinned ? 'thread-row--pinned' : '' ?>">
        <div>
            <?php if ($authorAvatar !== ''): ?>
                <img src="<?= htmlspecialchars($authorAvatar, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8') ?>" class="thread-row__avatar" />
            <?php else: ?>
                <div class="avatar-fallback avatar-fallback--md"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
        </div>
        <div class="thread-row__main">
            <div class="thread-row__title-wrap">
                <?php if ($isPinned): ?>
                    <span class="badge badge--primary text-[10px]">
                        <i class="fa-solid fa-thumbtack mr-1"></i><?= htmlspecialchars((string)__('messages.pinned')) ?>
                    </span>
                <?php endif; ?>
                <?php if (!empty($thread->prefix_id)): ?>
                    <?php \App\View\ViewRenderer::include(\App\Core\Path::themePartial('default', 'thread_prefix.php'), array_merge(get_defined_vars(), ['prefixId' => (int)$thread->prefix_id])); ?>
                <?php endif; ?>
                <h3 class="thread-row__title">
                    <a href="<?= htmlspecialchars($threadUrl, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string)$thread->title, ENT_QUOTES, 'UTF-8') ?></a>
                </h3>
                <?php if ($isSolved): ?>
                    <span class="badge badge--success text-[10px]">
                        <i class="fa-solid fa-check mr-1"></i><?= htmlspecialchars((string)__('threads.solution_badge')) ?>
                    </span>
                <?php endif; ?>
                <?php if ($isLocked): ?>
                    <span class="badge badge--warning text-[10px]">
                        <i class="fa-solid fa-lock mr-1"></i><?= htmlspecialchars((string)__('theme.thread.locked')) ?>
                    </span>
                <?php endif; ?>
            </div>
            <div class="thread-row__meta">
                <span><?= htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8') ?></span>
                <span>&bull;</span>
                <span><?= htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="thread-row__mobile-stats"><i class="fa-regular fa-comment text-[10px]"></i> <?= number_format($replyCount) ?></span>
            </div>
        </div>
        <div class="forum-row__stats">
            <div><?= number_format($replyCount) ?> <span><?= htmlspecialchars((string)__('messages.replies')) ?></span></div>
            <div><?= number_format($views) ?> <span><?= htmlspecialchars((string)__('messages.views')) ?></span></div>
        </div>
        <div class="forum-row__last-post">
            <div class="forum-row__last-post-info">
                <span class="forum-row__last-post-title"><?= htmlspecialchars((string)($thread->last_post_author ?? $authorName)) ?></span>
                <span class="forum-row__last-post-meta"><?= htmlspecialchars((string)($thread->updated_at ?? $thread->created_at)) ?></span>
            </div>
        </div>
    </div>
<?php endforeach; ?>
<?php if ($hasMore): ?>
    <div class="py-3 text-center text-xs text-muted"
         hx-get="<?= htmlspecialchars(route('forum.index') . '?page=' . ((int)$page + 1), ENT_QUOTES, 'UTF-8') ?>"
         hx-trigger="revealed"
         hx-swap="outerHTML"
         hx-indicator="this"
         aria-live="polite">
        <span class="htmx-indicator"><?= htmlspecialchars(__('messages.loading'), ENT_QUOTES, 'UTF-8') ?></span>
    </div>
<?php endif; ?>
