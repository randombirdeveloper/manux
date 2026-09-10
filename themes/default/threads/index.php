<?php

declare(strict_types=1);

if (!empty($content)) {
    echo $content;
    return;
}

$threads = $threads ?? [];
$prefixes = $prefixes ?? [];
$selectedPrefixId = (int)($_GET['prefix'] ?? 0);
$categoryTitle = isset($category) && is_object($category)
    ? (string)$category->name
    : (isset($category) && is_array($category) ? (string)($category['name'] ?? '') : (string)__('theme.profile.threads'));
$categoryDesc = isset($category) && is_object($category)
    ? (string)($category->description ?? '')
    : (isset($category) && is_array($category) ? (string)($category['description'] ?? '') : '');
?>
<?php require dirname(__DIR__) . '/partials/breadcrumbs.php'; ?>

<div class="site-container py-6">
    <div class="forum-grid">
    <div class="forum-content">
        <div class="page-header">
            <div>
                <h1 class="page-title"><?= htmlspecialchars($categoryTitle) ?></h1>
                <?php if ($categoryDesc !== ''): ?>
                    <p class="page-subtitle"><?= htmlspecialchars($categoryDesc) ?></p>
                <?php endif; ?>
            </div>
            <div>
                <a href="<?= htmlspecialchars(route('threads.create') . (isset($category->id) ? '?category_id=' . $category->id : '')) ?>" class="btn btn--primary">
                    <i class="fa-solid fa-plus mr-1"></i><?= htmlspecialchars((string)__('threads.create_title')) ?>
                </a>
            </div>
        </div>

        <?php if (!empty($prefixes)): ?>
            <div class="filter-toolbar">
                <a href="<?= htmlspecialchars(url('/threads' . (isset($category->id) ? '?category_id=' . $category->id : ''))) ?>" class="btn btn--sm <?= $selectedPrefixId === 0 ? 'btn--primary' : 'btn--outline' ?>">
                    <?= htmlspecialchars((string)__('notifications.center.filter_all')) ?>
                </a>
                <?php foreach ($prefixes as $p): ?>
                    <?php
                    $pId = (int)($p->id ?? ($p['id'] ?? 0));
                    $pName = (string)($p->name ?? ($p['name'] ?? ''));
                    $isActive = $selectedPrefixId === $pId;
                    $prefixFilterUrl = url('/threads?prefix=' . $pId . (isset($category->id) ? '&category_id=' . $category->id : ''));
                    ?>
                    <a href="<?= htmlspecialchars($prefixFilterUrl) ?>" class="btn btn--sm <?= $isActive ? 'btn--primary' : 'btn--outline' ?>">
                        <i class="fa-solid fa-tag mr-1 text-[10px]"></i><?= htmlspecialchars($pName) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="category-block">
            <div class="category-block__header">
                <h2 class="category-block__title">
                    <i class="fa-solid fa-comments"></i>
                    <span><?= htmlspecialchars((string)__('theme.profile.threads')) ?></span>
                </h2>
                <span class="text-xs text-dim"><?= count($threads) ?> <?= htmlspecialchars((string)__('theme.profile.threads')) ?></span>
            </div>

            <?php if (empty($threads)): ?>
                <div class="empty-state">
                    <div class="empty-state__icon">
                        <i class="fa-regular fa-folder-open"></i>
                    </div>
                    <div class="empty-state__title"><?= htmlspecialchars((string)__('messages.no_threads_found')) ?></div>
                    <div class="empty-state__description"><?= htmlspecialchars((string)__('theme.empty.create_first_thread')) ?></div>
                    <a href="<?= htmlspecialchars(route('threads.create') . (isset($category->id) ? '?category_id=' . $category->id : '')) ?>" class="btn btn--primary btn--sm">
                        <i class="fa-solid fa-plus mr-1"></i><?= htmlspecialchars((string)__('threads.create_title')) ?>
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($threads as $index => $thread): ?>
                    <?php
                    $authorName = (string)($thread->author_name ?? ($thread->username ?? __('admin.common.admin_user')));
                    $authorAvatar = (string)($thread->author_avatar ?? ($thread->avatar ?? ''));
                    $initials = mb_strtoupper(mb_substr($authorName !== '' ? $authorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
                    $threadUrl = function_exists('route') ? route('threads.show', ['id' => $thread->id]) : url('/threads/' . $thread->id);
                    $replyCount = (int)($thread->reply_count ?? ($thread->posts_count ?? 0));
                    $viewCount = (int)($thread->views ?? 0);
                    $isPinned = !empty($thread->is_pinned);
                    $isLocked = !empty($thread->is_locked);
                    $isSolved = !empty($thread->is_solved) || !empty($thread->has_solution);
                    ?>
                    <div class="thread-row <?= $isPinned ? 'thread-row--pinned' : '' ?>">
                        <div>
                            <?php if ($authorAvatar !== ''): ?>
                                <img src="<?= htmlspecialchars($authorAvatar) ?>" alt="<?= htmlspecialchars($authorName) ?>" class="thread-row__avatar" />
                            <?php else: ?>
                                <div class="avatar-fallback avatar-fallback--md"><?= htmlspecialchars($initials) ?></div>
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
                                    <?php $prefixId = (int)$thread->prefix_id; require dirname(__DIR__) . '/partials/thread_prefix.php'; ?>
                                <?php endif; ?>
                                <h3 class="thread-row__title">
                                    <a href="<?= htmlspecialchars($threadUrl) ?>"><?= htmlspecialchars($thread->title) ?></a>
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
                                <span><?= htmlspecialchars($authorName) ?></span>
                                <span>&bull;</span>
                                <span><?= htmlspecialchars((string)$thread->created_at) ?></span>
                                <span class="thread-row__mobile-stats"><i class="fa-regular fa-comment text-[10px]"></i> <?= number_format($replyCount) ?></span>
                            </div>
                        </div>

                        <div class="forum-row__stats">
                            <div><?= number_format($replyCount) ?> <span><?= htmlspecialchars((string)__('messages.replies')) ?></span></div>
                            <div><?= number_format($viewCount) ?> <span><?= htmlspecialchars((string)__('messages.views')) ?></span></div>
                        </div>

                        <div class="forum-row__last-post">
                            <div class="forum-row__last-post-info">
                                <span class="forum-row__last-post-title"><?= htmlspecialchars((string)($thread->last_post_author ?? $authorName)) ?></span>
                                <span class="forum-row__last-post-meta"><?= htmlspecialchars((string)($thread->updated_at ?? $thread->created_at)) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if (!empty($pagination) && (int)($pagination['totalPages'] ?? 1) > 1): ?>
            <?php
            $curPage = (int)($pagination['page'] ?? 1);
            $totalPages = (int)($pagination['totalPages'] ?? 1);
            $baseUrl = url('/threads');
            $queryArgs = [];
            if (isset($category->id)) {
                $queryArgs['category_id'] = (int)$category->id;
            }
            if (!empty($selectedPrefixId)) {
                $queryArgs['prefix'] = $selectedPrefixId;
            }
            if (!empty($selectedSort) && $selectedSort !== 'recent') {
                $queryArgs['sort'] = $selectedSort;
            }
            if (!empty($selectedStatus)) {
                $queryArgs['status'] = $selectedStatus;
            }
            require dirname(__DIR__) . '/partials/pagination.php';
            ?>
        <?php endif; ?>
    </div>

    <?php require dirname(__DIR__) . '/partials/sidebar.php'; ?>
</div>
</div>
