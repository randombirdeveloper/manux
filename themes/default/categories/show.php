<?php

declare(strict_types=1);

$categories = $categories ?? [];
if (isset($category) && empty($categories)) {
    $categories = [$category];
}
$threads = $threads ?? [];
$prefixes = $prefixes ?? [];
$selectedPrefixId = (int)($selectedPrefixId ?? ($_GET['prefix'] ?? 0));
$selectedCat = $category ?? ($categories[0] ?? null);
$catTitle = is_object($selectedCat)
    ? (string)$selectedCat->name
    : (is_array($selectedCat) ? (string)($selectedCat['name'] ?? '') : (string)__('components.navbar.categories'));
$catDesc = is_object($selectedCat)
    ? (string)($selectedCat->description ?? '')
    : (is_array($selectedCat) ? (string)($selectedCat['description'] ?? '') : '');
$catId = is_object($selectedCat)
    ? (int)($selectedCat->id ?? 0)
    : (is_array($selectedCat) ? (int)($selectedCat['id'] ?? 0) : 0);
$catSlug = is_object($selectedCat)
    ? (string)($selectedCat->slug ?? (string)$catId)
    : (is_array($selectedCat) ? (string)($selectedCat['slug'] ?? (string)$catId) : (string)$catId);
$catBaseUrl = function_exists('route') ? route('categories.show', ['slug' => $catSlug, 'id' => (string)$catId]) : url('/category/' . $catSlug);
?>
<?php require dirname(__DIR__) . '/partials/breadcrumbs.php'; ?>

<div class="site-container py-6">
    <div class="forum-grid">
    <div class="forum-content">
        <div class="flex items-center justify-between flex-wrap gap-4 mb-2">
            <div>
                <h1 class="text-2xl font-bold text-white mb-1"><?= htmlspecialchars($catTitle) ?></h1>
                <?php if ($catDesc !== ''): ?>
                    <p class="text-xs text-muted mb-0"><?= htmlspecialchars($catDesc) ?></p>
                <?php endif; ?>
            </div>
            <div>
                <a href="<?= htmlspecialchars(route('threads.create') . ($catId > 0 ? '?category_id=' . $catId : '')) ?>" class="btn btn--primary">
                    <i class="fa-solid fa-plus mr-1"></i><?= htmlspecialchars((string)__('threads.create_title')) ?>
                </a>
            </div>
        </div>

        <?php if (!empty($prefixes)): ?>
            <div class="flex items-center gap-2 flex-wrap pb-1 mb-3">
                <a href="<?= htmlspecialchars($catBaseUrl) ?>" class="btn btn--sm <?= $selectedPrefixId === 0 ? 'btn--primary' : 'btn--outline' ?>">
                    <?= htmlspecialchars((string)__('notifications.center.filter_all')) ?>
                </a>
                <?php foreach ($prefixes as $p): ?>
                    <?php
                    $pId = (int)($p->id ?? ($p['id'] ?? 0));
                    $pName = (string)($p->name ?? ($p['name'] ?? ''));
                    $isActive = $selectedPrefixId === $pId;
                    $prefixFilterUrl = $catBaseUrl . '?prefix=' . $pId;
                    ?>
                    <a href="<?= htmlspecialchars($prefixFilterUrl) ?>" class="btn btn--sm <?= $isActive ? 'btn--primary' : 'btn--outline' ?>">
                        <i class="fa-solid fa-tag mr-1 text-[10px]"></i><?= htmlspecialchars($pName) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php foreach ($categories as $cat): ?>
            <?php
            $isCatObj = is_object($cat);
            $cName = $isCatObj ? (string)($cat->name ?? '') : (string)($cat['name'] ?? '');
            $cDesc = $isCatObj ? (string)($cat->description ?? '') : (string)($cat['description'] ?? '');
            $catForums = $isCatObj ? ($cat->forums ?? []) : ($cat['forums'] ?? []);
            ?>
            <?php if (!empty($catForums)): ?>
                <div class="category-block">
                    <div class="category-block__header">
                        <h2 class="category-block__title">
                            <i class="fa-solid fa-folder-tree"></i>
                            <span><?= htmlspecialchars($cName) ?></span>
                        </h2>
                    </div>

                    <?php foreach ($catForums as $forum): ?>
                        <?php
                        $isFObj = is_object($forum);
                        $fId = (int)($isFObj ? ($forum->id ?? 0) : ($forum['id'] ?? 0));
                        $fName = (string)($isFObj ? ($forum->name ?? '') : ($forum['name'] ?? ''));
                        $fDesc = (string)($isFObj ? ($forum->description ?? '') : ($forum['description'] ?? ''));
                        $fIcon = (string)($isFObj ? ($forum->icon ?? 'fa-comments') : ($forum['icon'] ?? 'fa-comments'));
                        $fThreads = (int)($isFObj ? ($forum->thread_count ?? 0) : ($forum['thread_count'] ?? 0));
                        $fPosts = (int)($isFObj ? ($forum->post_count ?? 0) : ($forum['post_count'] ?? 0));
                        $fSlug = (string)($isFObj ? ($forum->slug ?? $fId) : ($forum['slug'] ?? $fId));
                        $fUrl = function_exists('route') ? route('categories.show', ['slug' => $fSlug, 'id' => (string)$fId]) : url('/category/' . $fSlug);
                        $subforums = $isFObj ? ($forum->subforums ?? []) : ($forum['subforums'] ?? []);
                        ?>
                        <div class="forum-row">
                            <div class="forum-row__icon-wrap">
                                <i class="fa-solid <?= htmlspecialchars($fIcon) ?>"></i>
                            </div>

                            <div class="forum-row__main">
                                <h3 class="forum-row__title">
                                    <a href="<?= htmlspecialchars($fUrl) ?>"><?= htmlspecialchars($fName) ?></a>
                                </h3>
                                <?php if ($fDesc !== ''): ?>
                                    <p class="forum-row__description"><?= htmlspecialchars($fDesc) ?></p>
                                <?php endif; ?>

                                <?php if (!empty($subforums)): ?>
                                    <div class="forum-row__subforums">
                                        <span class="text-dim"><?= htmlspecialchars((string)__('components.navbar.categories')) ?>:</span>
                                        <?php foreach ($subforums as $sub): ?>
                                            <?php
                                             $isSubObj = is_object($sub);
                                             $subId = $isSubObj ? $sub->id : ($sub['id'] ?? 0);
                                             $subName = $isSubObj ? $sub->name : ($sub['name'] ?? '');
                                             $subSlug = (string)($isSubObj ? ($sub->slug ?? $subId) : ($sub['slug'] ?? $subId));
                                             $subUrl = function_exists('route') ? route('categories.show', ['slug' => $subSlug, 'id' => (string)$subId]) : url('/category/' . $subSlug);
                                            ?>
                                            <a href="<?= htmlspecialchars($subUrl) ?>" class="forum-row__subforum-link">
                                                <i class="fa-regular fa-folder text-[10px]"></i><?= htmlspecialchars((string)$subName) ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="forum-row__stats">
                                <div><?= $fThreads ?> <span><?= htmlspecialchars((string)__('messages.threads')) ?></span></div>
                                <div><?= $fPosts ?> <span><?= htmlspecialchars((string)__('admin.analytics.posts')) ?></span></div>
                            </div>

                            <div class="forum-row__last-post">
                                <div class="forum-row__last-post-info">
                                    <span class="forum-row__last-post-title"><?= htmlspecialchars((string)($isFObj ? ($forum->last_thread_title ?? __('messages.forum_discussions')) : ($forum['last_thread_title'] ?? __('messages.forum_discussions')))) ?></span>
                                    <span class="forum-row__last-post-meta"><?= htmlspecialchars((string)($isFObj ? ($forum->last_post_author ?? __('admin.common.admin_user')) : ($forum['last_post_author'] ?? __('admin.common.admin_user')))) ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

        <div class="category-block">
            <div class="category-block__header">
                <h2 class="category-block__title">
                    <i class="fa-solid fa-list-check"></i>
                    <span><?= htmlspecialchars((string)__('admin.nav.topics')) ?></span>
                </h2>
                <span class="text-xs text-dim"><?= (int)($pagination['total'] ?? count($threads)) ?> <?= htmlspecialchars((string)__('admin.nav.topics')) ?></span>
            </div>

            <?php if (empty($threads)): ?>
                <div class="p-8 text-center text-muted text-sm">
                    <?= htmlspecialchars((string)__('messages.no_threads_found')) ?>
                </div>
            <?php else: ?>
                <?php foreach ($threads as $thread): ?>
                    <?php
                    $isTObj = is_object($thread);
                    $tId = (int)($isTObj ? ($thread->id ?? 0) : ($thread['id'] ?? 0));
                    $tTitle = (string)($isTObj ? ($thread->title ?? '') : ($thread['title'] ?? ''));
                    $authorName = (string)($isTObj
                        ? ($thread->author_name ?? ($thread->username ?? __('admin.common.admin_user')))
                        : ($thread['author_name'] ?? ($thread['username'] ?? __('admin.common.admin_user'))));
                    $authorAvatar = (string)($isTObj
                        ? ($thread->author_avatar ?? ($thread->avatar ?? ''))
                        : ($thread['author_avatar'] ?? ($thread['avatar'] ?? '')));
                    $initials = mb_strtoupper(mb_substr($authorName !== '' ? $authorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
                    $threadUrl = function_exists('route') ? route('threads.show', ['id' => $tId]) : url('/threads/' . $tId);
                    $replyCount = (int)($isTObj ? ($thread->reply_count ?? ($thread->posts_count ?? 0)) : ($thread['reply_count'] ?? 0));
                    $viewCount = (int)($isTObj ? ($thread->views ?? 0) : ($thread['views'] ?? 0));
                    $prefixId = (int)($isTObj ? ($thread->prefix_id ?? 0) : ($thread['prefix_id'] ?? 0));
                    $createdAt = (string)($isTObj ? ($thread->created_at ?? '') : ($thread['created_at'] ?? ''));
                    $updatedAt = (string)($isTObj ? ($thread->updated_at ?? $createdAt) : ($thread['updated_at'] ?? $createdAt));
                    $lastAuthor = (string)($isTObj ? ($thread->last_post_author ?? $authorName) : ($thread['last_post_author'] ?? $authorName));
                    $isLocked = !empty($isTObj ? ($thread->is_locked ?? false) : ($thread['is_locked'] ?? false));
                    $isPinned = !empty($isTObj ? ($thread->is_pinned ?? false) : ($thread['is_pinned'] ?? false));
                    $isSolved = !empty($isTObj ? ($thread->is_solved ?? false) : ($thread['is_solved'] ?? false));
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
                                <?php if ($prefixId > 0): ?>
                                    <?php require dirname(__DIR__) . '/partials/thread_prefix.php'; ?>
                                <?php endif; ?>
                                <h3 class="thread-row__title">
                                    <a href="<?= htmlspecialchars($threadUrl) ?>"><?= htmlspecialchars($tTitle) ?></a>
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
                                <span><?= htmlspecialchars(substr($createdAt, 0, 10)) ?></span>
                            </div>
                        </div>

                        <div class="forum-row__stats">
                            <div><?= $replyCount ?> <span><?= htmlspecialchars((string)__('messages.replies')) ?></span></div>
                            <div><?= $viewCount ?> <span><?= htmlspecialchars((string)__('messages.views')) ?></span></div>
                        </div>

                        <div class="forum-row__last-post">
                            <div class="forum-row__last-post-info">
                                <span class="forum-row__last-post-title"><?= htmlspecialchars($lastAuthor) ?></span>
                                <span class="forum-row__last-post-meta"><?= htmlspecialchars(substr($updatedAt, 0, 10)) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if (isset($pagination) && (int)($pagination['totalPages'] ?? 1) > 1): ?>
            <?php
            $curPage = (int)($pagination['page'] ?? 1);
            $totalPages = (int)($pagination['totalPages'] ?? 1);
            $queryArgs = [];
            if (!empty($selectedPrefixId)) {
                $queryArgs['prefix'] = $selectedPrefixId;
            }
            ?>
            <nav class="flex items-center justify-center gap-2 py-4" aria-label="<?= htmlspecialchars((string)__('admin.nav.topics')) ?>">
                <?php if ($curPage > 1): ?>
                    <?php $prevUrl = $catBaseUrl . '?' . http_build_query(array_merge($queryArgs, ['page' => $curPage - 1])); ?>
                    <a href="<?= htmlspecialchars($prevUrl) ?>" class="btn btn--sm btn--outline">
                        <i class="fa-solid fa-chevron-left mr-1"></i><?= htmlspecialchars((string)__('messages.previous')) ?>
                    </a>
                <?php endif; ?>

                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php if ($p === 1 || $p === $totalPages || abs($p - $curPage) <= 2): ?>
                        <?php $pUrl = $catBaseUrl . '?' . http_build_query(array_merge($queryArgs, ['page' => $p])); ?>
                        <a href="<?= htmlspecialchars($pUrl) ?>" class="btn btn--sm <?= $p === $curPage ? 'btn--primary' : 'btn--outline' ?>">
                            <?= $p ?>
                        </a>
                    <?php elseif (abs($p - $curPage) === 3): ?>
                        <span class="text-xs text-muted px-1">&hellip;</span>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($curPage < $totalPages): ?>
                    <?php $nextUrl = $catBaseUrl . '?' . http_build_query(array_merge($queryArgs, ['page' => $curPage + 1])); ?>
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
