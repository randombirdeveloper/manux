<?php

declare(strict_types=1);

?>
<?php foreach ($threads as $thread): ?>
    <?php
    $threadId = (int)$thread->id;
    $authorName = (string)(!empty($thread->author_name) ? $thread->author_name : (!empty($thread->username) ? $thread->username : __('threads.anonymous_author')));
    $authorAvatar = \App\Core\UploadPathConfig::getAvatarUrl((string)($thread->author_avatar ?? ($thread->avatar ?? '')));
    $initials = mb_strtoupper(mb_substr($authorName !== '' ? $authorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
    $createdAt = function_exists('format_localized_date') ? format_localized_date((string)$thread->created_at) : substr((string)$thread->created_at, 0, 10);
    $views = (int)$thread->views;
    $replyCount = (int)($thread->reply_count ?? ($thread->posts_count ?? 0));
    $threadUrl = thread_url($thread);
    $isPinned = !empty($thread->is_pinned);
    $isLocked = !empty($thread->is_locked);
    $isSolved = !empty($thread->is_solved) || !empty($thread->has_solution);
    ?>
    <div class="thread-row <?= $isPinned ? 'thread-row--pinned' : '' ?>">
        <div class="thread-row__avatar-col user-avatar-wrap">
            <?php if ($authorAvatar !== ''): ?>
                <img src="<?= sanitize($authorAvatar) ?>" alt="<?= sanitize($authorName) ?>" class="thread-row__avatar user-avatar-img avatar" data-media-type="avatar" data-avatar-img />
                <span class="avatar-fallback avatar-fallback--md hidden" data-avatar-fallback aria-hidden="true"><?= sanitize($initials) ?></span>
            <?php else: ?>
                <span class="avatar-fallback avatar-fallback--md" data-avatar-fallback><?= sanitize($initials) ?></span>
            <?php endif; ?>
        </div>
        <div class="thread-row__main">
            <div class="thread-row__title-wrap">
                <?php if ($isPinned): ?>
                    <span class="badge badge--primary text-[10px]">
                        <i class="fa-solid fa-thumbtack mr-1"></i><?= sanitize((string)__('messages.pinned')) ?>
                    </span>
                <?php endif; ?>
                <?php if (!empty($thread->prefix_id)): ?>
                    <?php \App\Core\FileLoader::include(\App\Core\Path::themePartial('default', 'thread_prefix.php'), array_merge(get_defined_vars(), ['prefixId' => (int)$thread->prefix_id])); ?>
                <?php endif; ?>
                <h3 class="thread-row__title">
                    <a href="<?= sanitize($threadUrl) ?>"><?= sanitize(localized_value((string)$thread->title)) ?></a>
                </h3>
                <?php if ($isSolved): ?>
                    <span class="badge badge--success text-[10px]">
                        <i class="fa-solid fa-check mr-1"></i><?= sanitize((string)__('threads.solution_badge')) ?>
                    </span>
                <?php endif; ?>
                <?php if ($isLocked): ?>
                    <span class="badge badge--warning text-[10px]">
                        <i class="fa-solid fa-lock mr-1"></i><?= sanitize((string)__('theme.thread.locked')) ?>
                    </span>
                <?php endif; ?>
            </div>
            <div class="thread-row__meta">
                <span><?= sanitize($authorName) ?></span>
                <span>&bull;</span>
                <span><?= sanitize($createdAt) ?></span>
                <span class="thread-row__mobile-stats"><i class="fa-regular fa-comment text-[10px]"></i> <?= number_format($replyCount) ?></span>
            </div>
        </div>
        <div class="forum-row__stats">
            <div><?= number_format($replyCount) ?> <span><?= sanitize((string)__('messages.replies')) ?></span></div>
            <div><?= number_format($views) ?> <span><?= sanitize((string)__('messages.views')) ?></span></div>
        </div>
        <div class="forum-row__last-post">
            <div class="forum-row__last-post-info">
                <span class="forum-row__last-post-title"><?= sanitize((string)($thread->last_post_author ?? $authorName)) ?></span>
                <?php $threadLastPostAt = (string)($thread->updated_at ?? $thread->created_at); ?>
                <span class="forum-row__last-post-meta"><?= sanitize(function_exists('format_localized_date') ? format_localized_date($threadLastPostAt) : substr($threadLastPostAt, 0, 10)) ?></span>
            </div>
        </div>
    </div>
<?php endforeach; ?>
<?php if ($hasMore): ?>
    <div class="py-3 text-center text-xs text-muted"
         hx-get="<?= sanitize(route('forum.index') . '?page=' . ((int)$page + 1)) ?>"
         hx-trigger="revealed"
         hx-swap="outerHTML"
         hx-indicator="this"
         aria-live="polite">
        <span class="htmx-indicator"><?= sanitize(__('messages.loading')) ?></span>
    </div>
<?php endif; ?>
