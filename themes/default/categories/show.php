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
    ? localized_value((string)$selectedCat->name)
    : (is_array($selectedCat) ? localized_value((string)($selectedCat['name'] ?? '')) : (string)__('components.navbar.categories'));
$catDesc = is_object($selectedCat)
    ? localized_value((string)($selectedCat->description ?? ''))
    : (is_array($selectedCat) ? localized_value((string)($selectedCat['description'] ?? '')) : '');
$catId = is_object($selectedCat)
    ? (int)($selectedCat->id ?? 0)
    : (is_array($selectedCat) ? (int)($selectedCat['id'] ?? 0) : 0);
$catSlug = is_object($selectedCat)
    ? (string)($selectedCat->slug ?? (string)$catId)
    : (is_array($selectedCat) ? (string)($selectedCat['slug'] ?? (string)$catId) : (string)$catId);
$catImage = trim(is_object($selectedCat)
    ? (string)($selectedCat->image ?? '')
    : (is_array($selectedCat) ? (string)($selectedCat['image'] ?? '') : ''));
$catBannerImage = trim(is_object($selectedCat)
    ? (string)($selectedCat->banner_image ?? '')
    : (is_array($selectedCat) ? (string)($selectedCat['banner_image'] ?? '') : ''));
$catIcon = trim(is_object($selectedCat)
    ? (string)($selectedCat->icon ?? 'fa-folder-open')
    : (is_array($selectedCat) ? (string)($selectedCat['icon'] ?? 'fa-folder-open') : 'fa-folder-open'));
$catBaseUrl = route('categories.show', ['slug' => $catSlug, 'id' => (string)$catId]);
?>
<div class="site-container py-6">
    <?php \App\Core\FileLoader::include(\App\Core\Path::themePartial('default', 'breadcrumbs.php'), get_defined_vars()); ?>
    <div class="forum-card category-header-card <?= $catBannerImage !== '' ? 'category-header-card--with-banner' : '' ?> w-full">
        <?php if ($catBannerImage !== ''): ?>
            <img src="<?= sanitize($catBannerImage) ?>" alt="" class="category-header__banner-image" fetchpriority="high">
            <div class="category-header__banner-overlay" aria-hidden="true"></div>
        <?php endif; ?>
        <div class="category-header__content">
            <div class="category-header__left">
                <div class="category-header__icon-box">
                    <?php if ($catImage !== ''): ?>
                        <img src="<?= sanitize($catImage) ?>" alt="<?= sanitize($catTitle) ?>" class="category-header__thumbnail">
                        <span class="category-header__fallback-icon" aria-hidden="true"><i class="<?= sanitize(normalize_fa_icon($catIcon, 'fa-folder-open')) ?>"></i></span>
                    <?php else: ?>
                        <i class="<?= sanitize(normalize_fa_icon($catIcon, 'fa-folder-open')) ?>"></i>
                    <?php endif; ?>
                </div>
                <div class="category-header__meta">
                    <h1 class="category-header__title"><?= sanitize($catTitle) ?></h1>
                    <?php if ($catDesc !== ''): ?>
                        <p class="category-header__desc"><?= sanitize($catDesc) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="category-header__right">
                <a href="<?= sanitize(route('threads.create') . ($catId > 0 ? '?category_id=' . $catId : '')) ?>" class="btn btn--primary category-header__action">
                    <i class="fa-solid fa-plus mr-1"></i><?= sanitize((string)__('threads.create_title')) ?>
                </a>
            </div>
        </div>
    </div>

    <div class="forum-card search-card w-full">
        <form action="<?= sanitize(route('search.results')) ?>" method="GET" class="search-card__form" data-error-empty="<?= sanitize((string)__('theme.search.validation_empty')) ?>" novalidate role="search">
            <label for="category-search-input" class="search-card__label"><?= sanitize((string)__('theme.search.label')) ?></label>
            <div class="search-card__controls">
                <div class="search-card__input-wrap">
                    <i class="fa-solid fa-magnifying-glass search-card__icon" aria-hidden="true"></i>
                    <input type="search" id="category-search-input" name="q" class="search-card__input" placeholder="<?= sanitize((string)__('theme.header.search_placeholder')) ?>" autocomplete="off" />
                    <button type="button" class="search-card__clear-btn" aria-label="<?= sanitize((string)__('theme.search.clear')) ?>" hidden>
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
                <button type="submit" class="btn btn--primary search-card__btn"><?= sanitize((string)__('theme.search.button')) ?></button>
            </div>
        </form>
    </div>

        <?php if (!empty($prefixes)): ?>
            <div class="filter-toolbar">
                <a href="<?= sanitize($catBaseUrl) ?>" class="btn btn--sm <?= $selectedPrefixId === 0 ? 'btn--primary' : 'btn--outline' ?>">
                    <?= sanitize((string)__('notifications.center.filter_all')) ?>
                </a>
                <?php foreach ($prefixes as $p): ?>
                    <?php
                    $pId = (int)($p->id ?? ($p['id'] ?? 0));
                    $pName = (string)($p->name ?? ($p['name'] ?? ''));
                    $isActive = $selectedPrefixId === $pId;
                    $prefixFilterUrl = $catBaseUrl . '?prefix=' . $pId;
                    ?>
                    <a href="<?= sanitize($prefixFilterUrl) ?>" class="btn btn--sm <?= $isActive ? 'btn--primary' : 'btn--outline' ?>">
                        <i class="fa-solid fa-tag mr-1 text-[10px]"></i><?= sanitize($pName) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php foreach ($categories as $cat): ?>
            <?php
            $isCatObj = is_object($cat);
            $rawName = $isCatObj ? ($cat->name ?? '') : ($cat['name'] ?? '');
            $rawDesc = $isCatObj ? ($cat->description ?? '') : ($cat['description'] ?? '');
            $cName = localized_value($rawName);
            $cDesc = localized_value($rawDesc);
            $catForums = $isCatObj ? ($cat->forums ?? []) : ($cat['forums'] ?? []);
            ?>
            <?php if (!empty($catForums)): ?>
                <div class="category-block mb-6">
                    <div class="category-block__header">
                        <h2 class="category-block__title">
                            <i class="fa-solid fa-folder-tree"></i>
                            <span><?= sanitize($cName) ?></span>
                        </h2>
                    </div>

                    <?php foreach ($catForums as $forum): ?>
                        <?php
                        $isFObj = is_object($forum);
                        $fId = (int)($isFObj ? ($forum->id ?? 0) : ($forum['id'] ?? 0));
                        $fName = localized_value((string)($isFObj ? ($forum->name ?? '') : ($forum['name'] ?? '')));
                        $fDesc = localized_value((string)($isFObj ? ($forum->description ?? '') : ($forum['description'] ?? '')));
                        $fIcon = (string)($isFObj ? ($forum->icon ?? 'fa-comments') : ($forum['icon'] ?? 'fa-comments'));
                        $fThreads = (int)($isFObj ? ($forum->thread_count ?? 0) : ($forum['thread_count'] ?? 0));
                        $fPosts = (int)($isFObj ? ($forum->post_count ?? 0) : ($forum['post_count'] ?? 0));
                        $fSlug = (string)($isFObj ? ($forum->slug ?? $fId) : ($forum['slug'] ?? $fId));
                        $fUrl = route('categories.show', ['slug' => $fSlug, 'id' => (string)$fId]);
                        $subforums = $isFObj ? ($forum->subforums ?? []) : ($forum['subforums'] ?? []);
                        ?>
                        <div class="forum-row" data-href="<?= sanitize($fUrl) ?>" role="link" tabindex="0">
                            <div class="forum-row__icon-wrap">
                                <i class="<?= sanitize(normalize_fa_icon($fIcon, 'fa-comments')) ?>"></i>
                            </div>

                            <div class="forum-row__main">
                                <h3 class="forum-row__title">
                                    <a href="<?= sanitize($fUrl) ?>"><?= sanitize($fName) ?></a>
                                </h3>
                                <?php if ($fDesc !== ''): ?>
                                    <p class="forum-row__description"><?= sanitize($fDesc) ?></p>
                                <?php endif; ?>

                                <?php if (!empty($subforums)): ?>
                                    <div class="forum-row__subforums">
                                        <span class="text-dim"><?= sanitize((string)__('components.navbar.categories')) ?>:</span>
                                        <?php foreach ($subforums as $sub): ?>
                                            <?php
                                             $isSubObj = is_object($sub);
                                            $subId = $isSubObj ? $sub->id : ($sub['id'] ?? 0);
                                            $subName = localized_value((string)($isSubObj ? $sub->name : ($sub['name'] ?? '')));
                                            $subSlug = (string)($isSubObj ? ($sub->slug ?? $subId) : ($sub['slug'] ?? $subId));
                                            $subUrl = route('categories.show', ['slug' => $subSlug, 'id' => (string)$subId]);
                                            ?>
                                            <a href="<?= sanitize($subUrl) ?>" class="forum-row__subforum-link">
                                                <i class="fa-regular fa-folder text-[10px]"></i><?= sanitize((string)$subName) ?>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="forum-row__stats">
                                <div><?= number_format($fThreads) ?> <span><?= sanitize((string)__('messages.threads')) ?></span></div>
                                <div><?= number_format($fPosts) ?> <span><?= sanitize((string)__('admin.analytics.posts')) ?></span></div>
                            </div>

                            <div class="forum-row__last-post">
                                <div class="forum-row__last-post-info">
                                    <span class="forum-row__last-post-title"><?= sanitize((string)($isFObj ? ($forum->last_thread_title ?? __('messages.forum_discussions')) : ($forum['last_thread_title'] ?? __('messages.forum_discussions')))) ?></span>
                                    <span class="forum-row__last-post-meta"><?= sanitize((string)($isFObj ? (!empty($forum->last_post_author) ? $forum->last_post_author : __('threads.anonymous_author')) : (!empty($forum['last_post_author']) ? $forum['last_post_author'] : __('threads.anonymous_author')))) ?></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>

        <section class="panel forum-card thread-section" id="widget-cat-threads">
            <div class="panel__header">
                <h2 class="panel__title">
                    <span class="panel__title-icon"><i class="fa-solid fa-comments"></i></span>
                    <span><?= sanitize((string)__('admin.nav.topics')) ?></span>
                </h2>
                <div class="panel__actions">
                    <span class="badge badge--secondary"><?= (int)($pagination['total'] ?? count($threads)) ?> <?= sanitize((string)__('admin.nav.topics')) ?></span>
                    <button type="button" class="panel__collapse-btn" data-collapse-target="#cat-threads-body" data-collapse-storage="collapse_cat_<?= $catId ?>_threads" aria-controls="cat-threads-body" aria-expanded="true" aria-label="<?= sanitize((string)__('theme.sections.collapse')) ?>" data-collapse-expand-label="<?= sanitize((string)__('theme.sections.expand')) ?>" data-collapse-collapse-label="<?= sanitize((string)__('theme.sections.collapse')) ?>">
                        <i class="fa-solid fa-chevron-up panel__collapse-icon"></i>
                    </button>
                </div>
            </div>
            <div id="cat-threads-body" class="forum-card__body p-0">

            <?php if (empty($threads)): ?>
                <div class="p-4">
                    <?= render_status_card([
                        'variant' => 'info',
                        'icon' => 'fa-solid fa-folder-open',
                        'title' => (string)__('messages.no_threads_found'),
                        'message' => (string)__('theme.empty.create_first_thread'),
                        'actions' => [
                            [
                                'label' => (string)__('threads.create_title'),
                                'url' => route('threads.create') . ($catId > 0 ? '?category_id=' . $catId : ''),
                                'class' => 'btn btn--primary btn--sm',
                                'icon' => 'fa-solid fa-plus',
                            ]
                        ]
                    ]) ?>
                </div>
            <?php else: ?>
                <?php foreach ($threads as $thread): ?>
                    <?php
                    $isTObj = is_object($thread);
                    $tId = (int)($isTObj ? ($thread->id ?? 0) : ($thread['id'] ?? 0));
                    $tTitle = localized_value((string)($isTObj ? ($thread->title ?? '') : ($thread['title'] ?? '')));
                    $authorName = (string)($isTObj
                        ? (!empty($thread->author_name) ? $thread->author_name : (!empty($thread->username) ? $thread->username : __('threads.anonymous_author')))
                        : (!empty($thread['author_name']) ? $thread['author_name'] : (!empty($thread['username']) ? $thread['username'] : __('threads.anonymous_author'))));
                    $authorAvatar = \App\Core\UploadPathConfig::getAvatarUrl((string)($isTObj
                        ? ($thread->author_avatar ?? ($thread->avatar ?? ''))
                        : ($thread['author_avatar'] ?? ($thread['avatar'] ?? ''))));
                    $initials = mb_strtoupper(mb_substr($authorName !== '' ? $authorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
                    $threadUrl = thread_url($thread);
                    $replyCount = (int)($isTObj ? ($thread->reply_count ?? ($thread->posts_count ?? 0)) : ($thread['reply_count'] ?? 0));
                    $viewCount = (int)($isTObj ? ($thread->views ?? 0) : ($thread['views'] ?? 0));
                    $prefixId = (int)($isTObj ? ($thread->prefix_id ?? 0) : ($thread['prefix_id'] ?? 0));
                    $createdAt = (string)($isTObj ? ($thread->created_at ?? '') : ($thread['created_at'] ?? ''));
                    $updatedAt = (string)($isTObj ? ($thread->updated_at ?? $createdAt) : ($thread['updated_at'] ?? $createdAt));
                    $lastAuthor = (string)($isTObj ? ($thread->last_post_author ?? $authorName) : ($thread['last_post_author'] ?? $authorName));
                    $lastAuthorId = (int)($isTObj ? ($thread->last_post_author_id ?? ($thread->user_id ?? 0)) : ($thread['last_post_author_id'] ?? ($thread['user_id'] ?? 0)));
                    $lastAuthorProfileUrl = $lastAuthorId > 0 && function_exists('route')
                        ? route('user.profile', ['username' => $lastAuthor !== '' ? $lastAuthor : 'user', 'id' => (string)$lastAuthorId])
                        : '';
                    $isLocked = !empty($isTObj ? ($thread->is_locked ?? false) : ($thread['is_locked'] ?? false));
                    $isPinned = !empty($isTObj ? ($thread->is_pinned ?? false) : ($thread['is_pinned'] ?? false));
                    $isSolved = !empty($isTObj ? ($thread->is_solved ?? false) : ($thread['is_solved'] ?? false));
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
                                <?php if ($prefixId > 0): ?>
                                    <?php \App\Core\FileLoader::include(\App\Core\Path::themePartial('default', 'thread_prefix.php'), array_merge(get_defined_vars(), ['prefixId' => $prefixId])); ?>
                                <?php endif; ?>
                                <h3 class="thread-row__title">
                                    <a href="<?= sanitize($threadUrl) ?>"><?= sanitize($tTitle) ?></a>
                                </h3>
                                <?php if ($isSolved): ?>
                                    <span class="badge badge--success text-[10px]">
                                        <i class="fa-solid fa-check mr-1"></i><?= sanitize((string)__('threads.solution_badge')) ?>
                                    </span>
                                <?php endif; ?>
                                <?php if ($isLocked): ?>
                                    <span class="badge badge--warning text-[10px]">
                                        <i class="fa-solid fa-lock mr-1"></i><?= sanitize((string)__('admin.common.locked')) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="thread-row__meta">
                                <span><?= sanitize($authorName) ?></span>
                                <span>&bull;</span>
                                <span><?= sanitize(function_exists('format_localized_date') ? format_localized_date($createdAt) : substr($createdAt, 0, 10)) ?></span>
                                <span class="thread-row__mobile-stats">
                                    <i class="fa-regular fa-comment-dots forum-stat-icon--replies" aria-hidden="true"></i>
                                    <strong><?= number_format($replyCount) ?></strong>
                                </span>
                            </div>
                        </div>

                        <div class="forum-row__stats">
                            <div class="forum-row__metric forum-row__metric--replies" title="<?= sanitize((string)__('messages.replies')) ?>: <?= number_format($replyCount) ?>">
                                <i class="fa-regular fa-comment-dots forum-stat-icon--replies" aria-hidden="true"></i>
                                <span class="forum-row__metric-val"><?= number_format($replyCount) ?></span>
                                <span class="forum-row__metric-lbl"><?= sanitize((string)__('messages.replies')) ?></span>
                            </div>
                            <div class="forum-row__metric forum-row__metric--views" title="<?= sanitize((string)__('messages.views')) ?>: <?= number_format($viewCount) ?>">
                                <i class="fa-regular fa-eye forum-stat-icon--views" aria-hidden="true"></i>
                                <span class="forum-row__metric-val"><?= number_format($viewCount) ?></span>
                                <span class="forum-row__metric-lbl"><?= sanitize((string)__('messages.views')) ?></span>
                            </div>
                        </div>

                        <div class="forum-row__last-post">
                            <div class="forum-row__last-post-info">
                                <?php if ($lastAuthorProfileUrl !== ''): ?>
                                    <a href="<?= sanitize($lastAuthorProfileUrl) ?>" class="forum-row__last-post-title" title="<?= sanitize($lastAuthor) ?>"><?= sanitize($lastAuthor) ?></a>
                                <?php else: ?>
                                    <span class="forum-row__last-post-title" title="<?= sanitize($lastAuthor) ?>"><?= sanitize($lastAuthor) ?></span>
                                <?php endif; ?>
                                <span class="forum-row__last-post-meta"><?= sanitize(function_exists('format_localized_date') ? format_localized_date($updatedAt) : substr($updatedAt, 0, 10)) ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            </div>
        </section>

        <?php if (isset($pagination) && (int)($pagination['totalPages'] ?? 1) > 1): ?>
            <?php
            $curPage = (int)($pagination['page'] ?? 1);
            $totalPages = (int)($pagination['totalPages'] ?? 1);
            $baseUrl = $catBaseUrl;
            $queryArgs = [];
            if (!empty($selectedPrefixId)) {
                $queryArgs['prefix'] = $selectedPrefixId;
            }
            \App\Core\FileLoader::include(\App\Core\Path::themePartial('default', 'pagination.php'), get_defined_vars());
            ?>
        <?php endif; ?>
</div>
