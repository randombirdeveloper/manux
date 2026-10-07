<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()
    ->enqueue('blog_css')
    ->enqueue('blog_slider_js')
    ->enqueue('blog_view_js');

$posts = $posts ?? [];
$currentPage = (int)($currentPage ?? 1);
$totalPages = (int)($totalPages ?? 1);
$totalCount = (int)($totalCount ?? 0);
$categories = $categories ?? [];
$tags = $tags ?? [];
$popularPosts = $popularPosts ?? [];
$activeCategory = $activeCategory ?? null;
$activeTag = $activeTag ?? null;
$activeAuthor = $activeAuthor ?? null;
$search = (string)($search ?? '');
$scope = (string)($scope ?? 'general');
$sort = (string)($sort ?? 'newest');
$categoryId = $categoryId ?? ($activeCategory?->getId());
$tagId = $tagId ?? ($activeTag?->getId());
$authorId = $authorId ?? ($activeAuthor['id'] ?? null);
$dateFrom = (string)($dateFrom ?? '');
$dateTo = (string)($dateTo ?? '');

$viewModeEnum = \App\Plugins\BlogPlugin\Domain\Enums\BlogViewMode::fromOrDefault($_COOKIE['blog_layout_mode'] ?? null);
$layoutMode = $viewModeEnum->value;

$hasActiveFilters = ($search !== '' || $activeCategory !== null || $activeTag !== null || $activeAuthor !== null || $categoryId !== null || $tagId !== null || $authorId !== null || $dateFrom !== '' || $dateTo !== '' || ($sort !== 'newest' && $sort !== 'date'));

$buildUrl = static function (array $overrides = []) use ($search, $scope, $sort, $categoryId, $tagId, $authorId, $dateFrom, $dateTo): string {
    $current = [
        'q' => $search !== '' ? $search : null,
        'scope' => $scope !== 'general' && $scope !== '' ? $scope : null,
        'sort' => $sort !== 'newest' && $sort !== 'date' ? $sort : null,
        'category' => $categoryId !== null && (int)$categoryId > 0 ? (int)$categoryId : null,
        'tag' => $tagId !== null && (int)$tagId > 0 ? (int)$tagId : null,
        'author' => $authorId !== null && (int)$authorId > 0 ? (int)$authorId : null,
        'date_from' => $dateFrom !== '' ? $dateFrom : null,
        'date_to' => $dateTo !== '' ? $dateTo : null,
    ];

    $merged = array_merge($current, $overrides);
    $filtered = array_filter($merged, static fn ($v): bool => $v !== null && $v !== '');
    $qs = http_build_query($filtered);

    return route('blog.index') . ($qs !== '' ? '?' . $qs : '');
};

$userRoleId = (int)($_SESSION['role_id'] ?? ($_SESSION['user']['role_id'] ?? 0));
$currentUserId = (int)(current_user_id() ?? 0);
$isAdmin = function_exists('current_user_has_capability') && (
    current_user_has_capability(\App\Domain\Enums\SystemCapability::ADMIN_ACCESS, $currentUserId)
    || current_user_has_capability(\App\Domain\Enums\SystemCapability::ROOT, $currentUserId)
);

$rbac = function_exists('app') && app()->has(\App\Auth\RbacEngine::class) ? app(\App\Auth\RbacEngine::class) : null;
$canCreateBlog = $isAdmin || ($rbac !== null && $userRoleId > 0 && $rbac->roleHasPermission($userRoleId, \App\Plugins\BlogPlugin\BlogPermission::CREATE));
$createBlogUrl = route('blog.author.create');

$breadcrumbs = [
    [
        'label' => (string)__('theme.breadcrumbs.home'),
        'url' => function_exists('route') ? route('forum.index') : '/',
        'active' => false,
    ],
];

if ($activeCategory !== null) {
    $breadcrumbs[] = [
        'label' => (string)__('blog.nav.blog'),
        'url' => route('blog.index'),
        'active' => false,
    ];
    $breadcrumbs[] = [
        'label' => (string)$activeCategory->getName(),
        'url' => route('blog.category', ['slug' => $activeCategory->getSlug()]),
        'active' => true,
    ];
} elseif ($activeTag !== null) {
    $breadcrumbs[] = [
        'label' => (string)__('blog.nav.blog'),
        'url' => route('blog.index'),
        'active' => false,
    ];
    $breadcrumbs[] = [
        'label' => '#' . (string)$activeTag->getName(),
        'url' => route('blog.tag', ['slug' => $activeTag->getSlug()]),
        'active' => true,
    ];
} elseif ($activeAuthor !== null) {
    $breadcrumbs[] = [
        'label' => (string)__('blog.nav.blog'),
        'url' => route('blog.index'),
        'active' => false,
    ];
    $breadcrumbs[] = [
        'label' => (string)($activeAuthor['username'] ?? ''),
        'url' => route('blog.index', ['author' => (int)($activeAuthor['id'] ?? 0)]),
        'active' => true,
    ];
} elseif ($search !== '') {
    $breadcrumbs[] = [
        'label' => (string)__('blog.nav.blog'),
        'url' => route('blog.index'),
        'active' => false,
    ];
    $breadcrumbs[] = [
        'label' => (string)__('blog.common.search_results'),
        'url' => route('blog.index', ['q' => $search]),
        'active' => true,
    ];
} else {
    $breadcrumbs[] = [
        'label' => (string)__('blog.nav.blog'),
        'url' => route('blog.index'),
        'active' => true,
    ];
}

$breadcrumbComponent = new \App\View\Components\Forum\BreadcrumbComponent();

ob_start();
?>
<form action="<?= sanitize(route('blog.index')) ?>" method="get" class="blog-filter-form" id="blog-filter-form" role="search" data-error-invalid-date-range="<?= sanitize(__('blog.validation.invalid_date_range')) ?>">
    <?php if ($authorId !== null && (int)$authorId > 0): ?>
        <input type="hidden" name="author" value="<?= (int)$authorId ?>" />
    <?php endif; ?>
    <div class="blog-filter-form__main">
        <div class="blog-filter-form__search-wrap">
            <div class="blog-filter-form__input-group">
                <div class="blog-filter-form__search-box">
                    <i class="fa-solid fa-magnifying-glass blog-filter-form__search-icon" aria-hidden="true"></i>
                    <input
                        type="search"
                        name="q"
                        id="blog-search-input"
                        class="blog-filter-form__search-input"
                        placeholder="<?= sanitize(__('blog.common.search_placeholder')) ?>"
                        value="<?= sanitize($search) ?>"
                        autocomplete="off"
                    />
                </div>
                <button
                    type="button"
                    id="blog-filter-toggle"
                    class="blog-filter-toggle-btn<?= $hasActiveFilters ? ' is-active' : '' ?>"
                    aria-expanded="<?= $hasActiveFilters ? 'true' : 'false' ?>"
                    aria-controls="blog-filter-fields-panel"
                    aria-label="<?= sanitize(__('blog.common.toggle_filters')) ?>"
                    title="<?= sanitize(__('blog.common.toggle_filters')) ?>"
                >
                    <i class="fa-solid fa-filter" aria-hidden="true"></i>
                    <span class="blog-filter-toggle-btn__text"><?= sanitize(__('blog.common.filters')) ?></span>
                    <?php if ($hasActiveFilters): ?>
                        <span class="blog-filter-toggle-btn__dot" aria-hidden="true"></span>
                    <?php endif; ?>
                    <i class="fa-solid fa-chevron-down blog-filter-toggle-btn__chevron" aria-hidden="true"></i>
                </button>
                <button type="submit" class="blog-filter-search-submit" aria-label="<?= sanitize(__('blog.common.search_button')) ?>">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>

    <div id="blog-filter-fields-panel" class="blog-filter-form__fields<?= $hasActiveFilters ? ' is-expanded' : '' ?>"<?= $hasActiveFilters ? '' : ' inert' ?>>
        <div class="blog-filter-form__grid">
            <div class="blog-filter-field blog-filter-field--scope">
                <label for="filter-scope" class="blog-filter-label">
                    <i class="fa-solid fa-sliders" aria-hidden="true"></i>
                    <span><?= sanitize(__('blog.search.scope')) ?></span>
                </label>
                <select name="scope" id="filter-scope" class="form-select form-select--sm">
                    <?php foreach (\App\Plugins\BlogPlugin\Domain\Enums\BlogSearchScope::cases() as $scopeCase): ?>
                        <option value="<?= sanitize($scopeCase->value) ?>"<?= $scope === $scopeCase->value ? ' selected' : '' ?>>
                            <?= sanitize($scopeCase->label()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="blog-filter-field blog-filter-field--sort">
                <label for="filter-sort" class="blog-filter-label">
                    <i class="fa-solid fa-arrow-down-wide-short" aria-hidden="true"></i>
                    <span><?= sanitize(__('blog.common.sort')) ?></span>
                </label>
                <select name="sort" id="filter-sort" class="form-select form-select--sm">
                    <option value="newest"<?= ($sort === 'newest' || $sort === 'date') ? ' selected' : '' ?>><?= sanitize(__('blog.common.sort_newest')) ?></option>
                    <option value="popular"<?= $sort === 'popular' ? ' selected' : '' ?>><?= sanitize(__('blog.common.sort_popular')) ?></option>
                    <option value="title"<?= $sort === 'title' ? ' selected' : '' ?>><?= sanitize(__('blog.common.sort_title')) ?></option>
                </select>
            </div>

            <div class="blog-filter-field blog-filter-field--category">
                <label for="filter-category" class="blog-filter-label">
                    <i class="fa-solid fa-folder" aria-hidden="true"></i>
                    <span><?= sanitize(__('blog.common.filter_category')) ?></span>
                </label>
                <select name="category" id="filter-category" class="form-select form-select--sm">
                    <option value=""><?= sanitize(__('blog.common.all_categories')) ?></option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat->getId() ?>"<?= ($categoryId !== null && (int)$categoryId === $cat->getId()) ? ' selected' : '' ?>>
                            <?= sanitize($cat->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="blog-filter-field blog-filter-field--tag">
                <label for="filter-tag" class="blog-filter-label">
                    <i class="fa-solid fa-hashtag" aria-hidden="true"></i>
                    <span><?= sanitize(__('blog.common.filter_tag')) ?></span>
                </label>
                <select name="tag" id="filter-tag" class="form-select form-select--sm">
                    <option value=""><?= sanitize(__('blog.common.all_tags')) ?></option>
                    <?php foreach ($tags as $tg): ?>
                        <option value="<?= $tg->getId() ?>"<?= ($tagId !== null && (int)$tagId === $tg->getId()) ? ' selected' : '' ?>>
                            #<?= sanitize($tg->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="blog-filter-field blog-filter-field--date-range">
                <span class="blog-filter-label">
                    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                    <span><?= sanitize(__('blog.common.date_range')) ?></span>
                </span>
                <div class="blog-filter-date-inputs">
                    <input
                        type="date"
                        name="date_from"
                        id="filter-date-from"
                        class="form-input form-input--sm blog-filter-date-input"
                        value="<?= sanitize($dateFrom) ?>"
                        aria-label="<?= sanitize(__('blog.common.filter_date_from')) ?>"
                    />
                    <span class="blog-filter-date-separator" aria-hidden="true">&ndash;</span>
                    <input
                        type="date"
                        name="date_to"
                        id="filter-date-to"
                        class="form-input form-input--sm blog-filter-date-input"
                        value="<?= sanitize($dateTo) ?>"
                        aria-label="<?= sanitize(__('blog.common.filter_date_to')) ?>"
                    />
                </div>
            </div>
        </div>

        <div class="blog-filter-actions">
            <?php if ($hasActiveFilters): ?>
                <a href="<?= sanitize(route('blog.index')) ?>" class="btn btn--ghost btn--sm blog-filter-clear-btn">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <span><?= sanitize(__('blog.common.clear_filters')) ?></span>
                </a>
            <?php endif; ?>
            <button type="submit" class="btn btn--primary btn--sm blog-filter-apply-btn">
                <i class="fa-solid fa-check" aria-hidden="true"></i>
                <span><?= sanitize(__('blog.common.apply_filters')) ?></span>
            </button>
        </div>
    </div>
</form>
<?php
$renderedForm = ob_get_clean();

ob_start();
?>
<div id="blog-widgets-container" class="blog-widgets-container">
    <?php if (!empty($categories)): ?>
        <div class="blog-widget">
            <h3 class="blog-widget__title"><i class="fa-solid fa-folder-open"></i> <?= sanitize(__('blog.common.categories')) ?></h3>
            <ul class="blog-widget__categories">
                <?php foreach ($categories as $cat): ?>
                    <li class="blog-widget__cat-item">
                        <a href="<?= sanitize(route('blog.category', ['slug' => $cat->getSlug()])) ?>" class="blog-widget__cat-link<?= ($activeCategory && $activeCategory->getId() === $cat->getId()) ? ' is-active' : '' ?>">
                            <span class="blog-widget__cat-bullet" data-bg-color="<?= sanitize($cat->getColor()) ?>"></span>
                            <span class="blog-widget__cat-name"><?= sanitize($cat->getName()) ?></span>
                            <span class="blog-widget__cat-count"><?= $cat->getPostCount() ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (!empty($tags)): ?>
        <div class="blog-widget">
            <h3 class="blog-widget__title"><i class="fa-solid fa-tags"></i> <?= sanitize(__('blog.common.tags')) ?></h3>
            <div class="blog-widget__tags">
                <?php foreach ($tags as $tag): ?>
                    <a href="<?= sanitize(route('blog.tag', ['slug' => $tag->getSlug()])) ?>" class="blog-tag blog-tag--<?= sanitize($tag->getStyle()->value) ?><?= ($activeTag && $activeTag->getId() === $tag->getId()) ? ' is-active' : '' ?>" data-tag-color="<?= sanitize($tag->getColor()) ?>">
                        #<?= sanitize($tag->getName()) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!empty($popularPosts)): ?>
        <div class="blog-widget">
            <h3 class="blog-widget__title"><i class="fa-solid fa-fire"></i> <?= sanitize(__('blog.slider.popular_badge')) ?></h3>
            <div class="blog-widget__popular-list">
                <?php foreach ($popularPosts as $pop): ?>
                    <?php
                    if (!is_object($pop)) {
                        continue;
                    }
                    $popRev = method_exists($pop, 'getLiveRevision') ? ($pop->getLiveRevision() ?? $pop->getCurrentRevision()) : null;
                    if ($popRev === null) {
                        continue;
                    }
                    $popUrl = method_exists($pop, 'getSlug') ? route('blog.show', ['slug' => $pop->getSlug()]) : '#';
                    ?>
                    <a href="<?= sanitize($popUrl) ?>" class="blog-widget__pop-item">
                        <span class="blog-widget__pop-title"><?= sanitize($popRev->getTitle()) ?></span>
                        <span class="blog-widget__pop-meta"><i class="fa-regular fa-eye"></i> <?= $pop->getViewCount() ?> · <?= $pop->getReadingTime() ?> <?= sanitize(__('blog.common.min_read')) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php
$renderedWidgets = ob_get_clean();
?>
<div class="blog-page">
    <div class="blog-container">
        <div class="blog-breadcrumb-wrap">
            <?= $breadcrumbComponent->render(['show_home' => true], ['breadcrumbs' => $breadcrumbs]) ?>
        </div>

        <div class="blog-header-card forum-card blog-header-bar">
            <div class="blog-header-card__left">
                <div class="blog-header-card__icon-box" aria-hidden="true">
                    <?php if ($activeCategory !== null): ?>
                        <i class="fa-solid fa-folder-open"></i>
                    <?php elseif ($activeTag !== null): ?>
                        <i class="fa-solid fa-hashtag"></i>
                    <?php elseif ($activeAuthor !== null): ?>
                        <i class="fa-solid fa-user-pen"></i>
                    <?php elseif ($search !== ''): ?>
                        <i class="fa-solid fa-magnifying-glass"></i>
                    <?php else: ?>
                        <i class="fa-solid fa-newspaper"></i>
                    <?php endif; ?>
                </div>
                <h1 class="blog-header-card__title">
                    <?php if ($activeCategory !== null): ?>
                        <span class="blog-badge" data-cat-color="<?= sanitize($activeCategory->getColor()) ?>"><?= sanitize($activeCategory->getName()) ?></span>
                    <?php elseif ($activeTag !== null): ?>
                        <span class="blog-badge blog-badge--tag">#<?= sanitize($activeTag->getName()) ?></span>
                    <?php elseif ($activeAuthor !== null): ?>
                        <span class="blog-badge blog-badge--author"><i class="fa-solid fa-user-pen" aria-hidden="true"></i> <?= sanitize($activeAuthor['username'] ?? '') ?></span>
                    <?php elseif ($search !== ''): ?>
                        <span><?= sanitize(__('blog.common.filter')) ?>: "<?= sanitize($search) ?>"</span>
                    <?php else: ?>
                        <span><?= sanitize(__('blog.nav.blog')) ?></span>
                    <?php endif; ?>
                </h1>
                <span class="counter-badge blog-header-card__count"><?= sanitize(__('blog.common.posts_count', ['count' => $totalCount])) ?></span>
            </div>

            <div class="blog-header-card__right">
                <div class="blog-view-toggle" role="group" aria-label="<?= sanitize(__('blog.view_mode.label')) ?>">
                    <button type="button" class="blog-view-toggle__btn<?= $layoutMode === 'top' ? ' is-active' : '' ?>" data-blog-view-mode="top" aria-pressed="<?= $layoutMode === 'top' ? 'true' : 'false' ?>" title="<?= sanitize(__('blog.view_mode.top')) ?>">
                        <i class="fa-solid fa-table-cells-large" aria-hidden="true"></i>
                        <span><?= sanitize(__('blog.view_mode.top')) ?></span>
                    </button>
                    <button type="button" class="blog-view-toggle__btn<?= $layoutMode === 'sidebar' ? ' is-active' : '' ?>" data-blog-view-mode="sidebar" aria-pressed="<?= $layoutMode === 'sidebar' ? 'true' : 'false' ?>" title="<?= sanitize(__('blog.view_mode.sidebar')) ?>">
                        <i class="fa-solid fa-table-columns" aria-hidden="true"></i>
                        <span><?= sanitize(__('blog.view_mode.sidebar')) ?></span>
                    </button>
                </div>

                <?php if ($canCreateBlog): ?>
                    <a href="<?= sanitize($createBlogUrl) ?>" class="btn btn--primary btn--md blog-header-card__btn" hx-boost="false">
                        <i class="fa-solid fa-plus mr-1" aria-hidden="true"></i>
                        <span><?= sanitize(__('blog.author.write_blog')) ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div id="blog-filters-top-slot" class="blog-filters-top-slot">
            <?php if ($layoutMode === 'top'): ?>
                <?= $renderedForm ?>
            <?php endif; ?>
        </div>

        <?php if ($hasActiveFilters): ?>
            <div class="blog-active-filters" role="region" aria-label="<?= sanitize(__('blog.common.active_filters')) ?>">
                <div class="blog-active-filters__header">
                    <i class="fa-solid fa-filter blog-active-filters__icon" aria-hidden="true"></i>
                    <span class="blog-active-filters__label"><?= sanitize(__('blog.common.active_filters')) ?>:</span>
                </div>
                <div class="blog-active-filters__list">
                    <?php if ($search !== ''): ?>
                        <span class="blog-filter-badge">
                            <i class="fa-solid fa-magnifying-glass blog-filter-badge__icon" aria-hidden="true"></i>
                            <span class="blog-filter-badge__text">"<?= sanitize($search) ?>" (<?= sanitize(\App\Plugins\BlogPlugin\Domain\Enums\BlogSearchScope::fromOrDefault($scope)->label()) ?>)</span>
                            <a href="<?= sanitize($buildUrl(['q' => null, 'page' => null])) ?>" class="blog-filter-badge__remove" aria-label="<?= sanitize(__('blog.common.remove_filter')) ?>"><i class="fa-solid fa-xmark" aria-hidden="true"></i></a>
                        </span>
                    <?php endif; ?>
                    <?php if ($activeCategory !== null): ?>
                        <span class="blog-filter-badge">
                            <i class="fa-solid fa-folder-open blog-filter-badge__icon" aria-hidden="true"></i>
                            <span class="blog-filter-badge__text"><?= sanitize($activeCategory->getName()) ?></span>
                            <a href="<?= sanitize($buildUrl(['category' => null, 'page' => null])) ?>" class="blog-filter-badge__remove" aria-label="<?= sanitize(__('blog.common.remove_filter')) ?>"><i class="fa-solid fa-xmark" aria-hidden="true"></i></a>
                        </span>
                    <?php endif; ?>
                    <?php if ($activeTag !== null): ?>
                        <span class="blog-filter-badge">
                            <i class="fa-solid fa-hashtag blog-filter-badge__icon" aria-hidden="true"></i>
                            <span class="blog-filter-badge__text"><?= sanitize($activeTag->getName()) ?></span>
                            <a href="<?= sanitize($buildUrl(['tag' => null, 'page' => null])) ?>" class="blog-filter-badge__remove" aria-label="<?= sanitize(__('blog.common.remove_filter')) ?>"><i class="fa-solid fa-xmark" aria-hidden="true"></i></a>
                        </span>
                    <?php endif; ?>
                    <?php if ($activeAuthor !== null): ?>
                        <span class="blog-filter-badge">
                            <i class="fa-solid fa-user blog-filter-badge__icon" aria-hidden="true"></i>
                            <span class="blog-filter-badge__text"><?= sanitize($activeAuthor['username'] ?? '') ?></span>
                            <a href="<?= sanitize($buildUrl(['author' => null, 'page' => null])) ?>" class="blog-filter-badge__remove" aria-label="<?= sanitize(__('blog.common.remove_filter')) ?>"><i class="fa-solid fa-xmark" aria-hidden="true"></i></a>
                        </span>
                    <?php endif; ?>
                    <?php if ($dateFrom !== ''): ?>
                        <span class="blog-filter-badge">
                            <i class="fa-regular fa-calendar blog-filter-badge__icon" aria-hidden="true"></i>
                            <span class="blog-filter-badge__text">&ge; <?= sanitize($dateFrom) ?></span>
                            <a href="<?= sanitize($buildUrl(['date_from' => null, 'page' => null])) ?>" class="blog-filter-badge__remove" aria-label="<?= sanitize(__('blog.common.remove_filter')) ?>"><i class="fa-solid fa-xmark" aria-hidden="true"></i></a>
                        </span>
                    <?php endif; ?>
                    <?php if ($dateTo !== ''): ?>
                        <span class="blog-filter-badge">
                            <i class="fa-regular fa-calendar blog-filter-badge__icon" aria-hidden="true"></i>
                            <span class="blog-filter-badge__text">&le; <?= sanitize($dateTo) ?></span>
                            <a href="<?= sanitize($buildUrl(['date_to' => null, 'page' => null])) ?>" class="blog-filter-badge__remove" aria-label="<?= sanitize(__('blog.common.remove_filter')) ?>"><i class="fa-solid fa-xmark" aria-hidden="true"></i></a>
                        </span>
                    <?php endif; ?>
                    <a href="<?= sanitize(route('blog.index')) ?>" class="blog-filter-clear-all" role="button">
                        <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                        <span><?= sanitize(__('blog.common.clear_filters')) ?></span>
                    </a>
                </div>
            </div>
        <?php endif; ?>

        <?php
        $isFirstPageUnfiltered = ($activeCategory === null && $activeTag === null && $activeAuthor === null && $search === '' && $currentPage === 1 && empty($dateFrom) && empty($dateTo));
?>
        <?php if ($isFirstPageUnfiltered && $totalCount > 1): ?>
            <div class="blog-hero-slot<?= $layoutMode === 'sidebar' ? ' hidden' : '' ?>" id="blog-hero-slot"<?= $layoutMode === 'sidebar' ? ' hidden' : '' ?>>
                <?= \App\View\Components\ComponentRegistry::getInstance()->get('blog_slider')?->render() ?? '' ?>
            </div>
        <?php endif; ?>

        <div class="blog-layout" data-layout-mode="<?= sanitize($layoutMode) ?>">
            <main class="blog-main-content">
                <?php if (empty($posts)): ?>
                    <?php
            $actions = [];
                    if ($hasActiveFilters) {
                        $actions[] = [
                            'label' => __('blog.common.clear_filters'),
                            'url' => route('blog.index'),
                            'class' => 'btn btn--outline',
                            'icon' => 'fa-solid fa-filter-circle-xmark',
                        ];
                    }
                    if (!empty($_SESSION['user'])) {
                        $actions[] = [
                            'label' => __('blog.author.write_first'),
                            'url' => route('blog.author.create'),
                            'class' => 'btn btn--primary',
                            'icon' => 'fa-solid fa-pen-nib',
                        ];
                    }
                    echo render_status_card([
                        'variant' => 'neutral',
                        'icon' => $hasActiveFilters ? 'fa-solid fa-magnifying-glass' : 'fa-solid fa-newspaper',
                        'title' => $hasActiveFilters ? __('blog.common.no_search_results') : __('blog.common.no_records'),
                        'message' => $hasActiveFilters ? __('blog.common.no_search_results_desc') : '',
                        'actions' => $actions,
                    ]);
                    ?>
                <?php else: ?>
                    <?php $isSinglePost = count($posts) === 1; ?>
                    <div class="blog-cards-grid<?= $isSinglePost ? ' blog-cards-grid--single' : '' ?>">
                        <?php foreach ($posts as $post): ?>
                            <?php
                            if (!is_object($post)) {
                                continue;
                            }
                            $rev = method_exists($post, 'getLiveRevision') ? ($post->getLiveRevision() ?? $post->getCurrentRevision()) : null;
                            if ($rev === null) {
                                continue;
                            }
                            $postUrl = method_exists($post, 'getSlug') ? route('blog.show', ['slug' => $post->getSlug()]) : '#';
                            $cover = $rev->getCoverImagePath();
                            $author = method_exists($post, 'getAuthorData') ? $post->getAuthorData() : null;
                            $categoriesList = method_exists($post, 'getCategories') ? $post->getCategories() : [];
                            ?>
                            <article class="blog-card<?= $isSinglePost ? ' blog-card--featured' : '' ?>" data-post-id="<?= $post->getId() ?>">
                                <a href="<?= sanitize($postUrl) ?>" class="blog-card__cover-link" tabindex="-1" data-load-text="<?= sanitize(__('blog.common.load_image')) ?>" data-retry-text="<?= sanitize(__('blog.common.retry')) ?>" data-loading-text="<?= sanitize(__('blog.common.image_loading')) ?>">
                                    <?php if ($cover): ?>
                                        <img src="<?= sanitize($cover) ?>" alt="<?= sanitize($rev->getTitle()) ?>" class="blog-card__cover" loading="lazy" data-cover-img />
                                    <?php else: ?>
                                        <?= render_blog_cover_placeholder($post->getId(), $rev->getTitle(), $isSinglePost ? 'large' : 'normal') ?>
                                    <?php endif; ?>
                                </a>

                                <div class="blog-card__body">
                                    <div class="blog-card__meta-top">
                                        <?php if (!empty($categoriesList)): ?>
                                            <?php foreach (array_slice($categoriesList, 0, 2) as $cat): ?>
                                                <a href="<?= sanitize(route('blog.category', ['slug' => $cat->getSlug()])) ?>" class="blog-card__category" data-cat-color="<?= sanitize($cat->getColor()) ?>">
                                                    <?= sanitize($cat->getName()) ?>
                                                </a>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                        <span class="blog-card__reading-time"><i class="fa-regular fa-clock"></i> <?= $post->getReadingTime() ?> <?= sanitize(__('blog.common.min_read')) ?></span>
                                        <?php if ($rev->isAiGenerated()): ?>
                                            <span class="blog-ai-badge" title="<?= sanitize(__('blog.editor.is_ai_generated_help')) ?>"><i class="fa-solid fa-robot"></i> <?= sanitize(__('blog.ai_generated')) ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <h2 class="blog-card__title">
                                        <a href="<?= sanitize($postUrl) ?>" class="blog-card__title-link"><?= sanitize($rev->getTitle()) ?></a>
                                    </h2>

                                    <p class="blog-card__excerpt">
                                        <?= sanitize($rev->getExcerpt() ?: mb_substr(strip_tags($rev->getContent()), 0, 130) . '...') ?>
                                    </p>

                                    <div class="blog-card__footer">
                                        <div class="blog-card__author">
                                            <?php if (function_exists('load_partial')): ?>
                                                <?php load_partial('avatar', [
                                                    'username' => $author['username'] ?? '',
                                                    'avatarUrl' => $author['avatar'] ?? '',
                                                    'size' => 28,
                                                    'loading' => 'lazy',
                                                    'class' => 'rounded-full inline-flex',
                                                ]); ?>
                                            <?php elseif (!empty($author['avatar'])): ?>
                                                <img src="<?= sanitize($author['avatar']) ?>" alt="<?= sanitize($author['username'] ?? '') ?>" class="blog-card__author-avatar" />
                                            <?php else: ?>
                                                <div class="blog-card__author-avatar blog-card__author-avatar--initial"><?= sanitize(strtoupper(substr($author['username'] ?? 'U', 0, 1))) ?></div>
                                            <?php endif; ?>
                                            <a href="<?= sanitize(route('blog.author', ['id' => $post->getAuthorId()])) ?>" class="blog-card__author-name"><?= sanitize($author['username'] ?? __('blog.common.anonymous_author')) ?></a>
                                        </div>

                                        <div class="blog-card__stats">
                                            <span class="blog-card__stat"><i class="fa-regular fa-eye"></i> <?= $post->getViewCount() ?></span>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($totalPages > 1): ?>
                        <nav class="blog-pagination" aria-label="<?= sanitize(__('blog.common.pagination')) ?>">
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <a href="<?= sanitize($buildUrl(['page' => $i])) ?>" class="blog-pagination__link<?= $i === $currentPage ? ' is-active' : '' ?>" aria-current="<?= $i === $currentPage ? 'page' : 'false' ?>">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>
                        </nav>
                    <?php endif; ?>
                <?php endif; ?>

                <div id="blog-widgets-bottom-slot" class="blog-widgets-bottom-slot">
                    <?php if ($layoutMode === 'top'): ?>
                        <?= $renderedWidgets ?>
                    <?php endif; ?>
                </div>
            </main>

            <aside class="blog-sidebar" id="blog-sidebar-slot">
                <?php if ($layoutMode === 'sidebar'): ?>
                    <?= $renderedForm ?>
                    <?= $renderedWidgets ?>
                <?php endif; ?>
            </aside>
        </div>
    </div>
</div>
