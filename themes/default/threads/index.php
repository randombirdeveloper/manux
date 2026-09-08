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
    : (isset($category) && is_array($category) ? (string)($category['name'] ?? '') : (string)__('admin.nav.topics'));
$categoryDesc = isset($category) && is_object($category)
    ? (string)($category->description ?? '')
    : (isset($category) && is_array($category) ? (string)($category['description'] ?? '') : '');
?>
<?php require dirname(__DIR__) . '/partials/breadcrumbs.php'; ?>

<div class="site-container py-6">
    <div class="forum-grid">
    <div class="forum-content">
        <div class="flex items-center justify-between flex-wrap gap-4 mb-2">
            <div>
                <h1 class="text-2xl font-bold text-white mb-1"><?= htmlspecialchars($categoryTitle) ?></h1>
                <?php if ($categoryDesc !== ''): ?>
                    <p class="text-xs text-muted mb-0"><?= htmlspecialchars($categoryDesc) ?></p>
                <?php endif; ?>
            </div>
            <div>
                <a href="<?= htmlspecialchars(route('threads.create') . (isset($category->id) ? '?category_id=' . $category->id : '')) ?>" class="btn btn--primary">
                    <i class="fa-solid fa-plus mr-1"></i><?= htmlspecialchars((string)__('threads.create_title')) ?>
                </a>
            </div>
        </div>

        <?php if (!empty($prefixes)): ?>
            <div class="flex items-center gap-2 flex-wrap pb-1">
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
                    <span><?= htmlspecialchars((string)__('admin.nav.topics')) ?></span>
                </h2>
                <span class="text-xs text-dim"><?= count($threads) ?> <?= htmlspecialchars((string)__('admin.nav.topics')) ?></span>
            </div>

            <?php if (empty($threads)): ?>
                <div class="p-8 text-center text-muted text-sm">
                    <?= htmlspecialchars((string)__('messages.no_threads_found')) ?>
                </div>
            <?php else: ?>
                <?php foreach ($threads as $thread): ?>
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
                    <div class="thread-row <?= $isPinned ? 'thread-row--pinned bg-primary/5 border-l-2 border-l-primary' : '' ?>">
                        <div>
                            <?php if ($authorAvatar !== ''): ?>
                                <img src="<?= htmlspecialchars($authorAvatar) ?>" alt="<?= htmlspecialchars($authorName) ?>" class="thread-row__avatar" />
                            <?php else: ?>
                                <div class="postbit__avatar-fallback w-10 h-10 text-sm"><?= htmlspecialchars($initials) ?></div>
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
                                        <i class="fa-solid fa-lock mr-1"></i><?= htmlspecialchars((string)__('admin.common.locked')) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="thread-row__meta">
                                <span><?= htmlspecialchars($authorName) ?></span>
                                <span>&bull;</span>
                                <span><?= htmlspecialchars((string)$thread->created_at) ?></span>
                            </div>
                        </div>

                        <div class="forum-row__stats">
                            <div><?= $replyCount ?> <span><?= htmlspecialchars((string)__('messages.replies')) ?></span></div>
                            <div><?= $viewCount ?> <span><?= htmlspecialchars((string)__('messages.views')) ?></span></div>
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
            ?>
            <nav class="flex items-center justify-center gap-2 py-4" aria-label="<?= htmlspecialchars((string)__('admin.nav.topics')) ?>">
                <?php if ($curPage > 1): ?>
                    <?php $prevUrl = url('/threads?' . http_build_query(array_merge($queryArgs, ['page' => $curPage - 1]))); ?>
                    <a href="<?= htmlspecialchars($prevUrl) ?>" class="btn btn--sm btn--outline">
                        <i class="fa-solid fa-chevron-left mr-1"></i><?= htmlspecialchars((string)__('messages.previous')) ?>
                    </a>
                <?php endif; ?>

                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php if ($p === 1 || $p === $totalPages || abs($p - $curPage) <= 2): ?>
                        <?php $pUrl = url('/threads?' . http_build_query(array_merge($queryArgs, ['page' => $p]))); ?>
                        <a href="<?= htmlspecialchars($pUrl) ?>" class="btn btn--sm <?= $p === $curPage ? 'btn--primary' : 'btn--outline' ?>">
                            <?= $p ?>
                        </a>
                    <?php elseif (abs($p - $curPage) === 3): ?>
                        <span class="text-xs text-muted px-1">&hellip;</span>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($curPage < $totalPages): ?>
                    <?php $nextUrl = url('/threads?' . http_build_query(array_merge($queryArgs, ['page' => $curPage + 1]))); ?>
                    <a href="<?= htmlspecialchars($nextUrl) ?>" class="btn btn--sm btn--outline">
                        <?= htmlspecialchars((string)__('messages.next')) ?><i class="fa-solid fa-chevron-right ml-1"></i>
                    </a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>

    <?php require dirname(__DIR__) . '/partials/sidebar.php'; ?>
</div>
</div>
