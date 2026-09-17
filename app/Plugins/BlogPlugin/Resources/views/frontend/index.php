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

ob_start();
?>
<form id="blog-filter-form" action="<?= sanitize(route('blog.index')) ?>" method="GET" class="blog-filter-form" role="search">
    <?php if ($authorId): ?><input type="hidden" name="author" value="<?= (int)$authorId ?>" /><?php endif; ?>

    <div class="blog-filter-form__search-wrap">
        <div class="blog-filter-form__input-group">
            <i class="fa-solid fa-magnifying-glass blog-filter-form__search-icon" aria-hidden="true"></i>
            <input type="search" name="q" value="<?= sanitize($search) ?>" placeholder="<?= sanitize(__('blog.common.search_placeholder')) ?>" class="blog-filter-form__search-input" />
            <select name="scope" class="blog-filter-form__scope-select" aria-label="<?= sanitize(__('blog.search.scope')) ?>">
                <?php foreach (\App\Plugins\BlogPlugin\Domain\Enums\BlogSearchScope::cases() as $scopeCase): ?>
                    <option value="<?= sanitize($scopeCase->value) ?>"<?= $scope === $scopeCase->value ? ' selected' : '' ?>>
                        <?= sanitize($scopeCase->label()) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="blog-filter-form__fields">
        <div class="blog-filter-field blog-filter-field--sort">
            <label for="filter-sort" class="blog-filter-label"><?= sanitize(__('blog.common.sort')) ?></label>
            <select name="sort" id="filter-sort" class="form-select form-select--sm">
                <option value="newest"<?= in_array($sort, ['newest', 'date'], true) ? ' selected' : '' ?>><?= sanitize(__('blog.common.sort_latest')) ?></option>
                <option value="oldest"<?= $sort === 'oldest' ? ' selected' : '' ?>><?= sanitize(__('blog.common.sort_oldest')) ?></option>
                <option value="views"<?= $sort === 'views' ? ' selected' : '' ?>><?= sanitize(__('blog.common.sort_popular')) ?></option>
                <option value="title_asc"<?= $sort === 'title_asc' ? ' selected' : '' ?>><?= sanitize(__('blog.common.sort_title_asc')) ?></option>
            </select>
        </div>

        <div class="blog-filter-field">
            <label for="filter-category" class="blog-filter-label"><?= sanitize(__('blog.common.filter_category')) ?></label>
            <select name="category" id="filter-category" class="form-select form-select--sm">
                <option value=""><?= sanitize(__('blog.common.all')) ?></option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat->getId() ?>"<?= (int)$categoryId === (int)$cat->getId() ? ' selected' : '' ?>><?= sanitize($cat->getName()) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="blog-filter-field">
            <label for="filter-tag" class="blog-filter-label"><?= sanitize(__('blog.common.filter_tag')) ?></label>
            <select name="tag" id="filter-tag" class="form-select form-select--sm">
                <option value=""><?= sanitize(__('blog.common.all')) ?></option>
                <?php foreach ($tags as $tg): ?>
                    <option value="<?= (int)$tg->getId() ?>"<?= (int)$tagId === (int)$tg->getId() ? ' selected' : '' ?>>#<?= sanitize($tg->getName()) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="blog-filter-field">
            <label for="filter-date-from" class="blog-filter-label"><?= sanitize(__('blog.common.filter_date_from')) ?></label>
            <input type="date" name="date_from" id="filter-date-from" value="<?= sanitize($dateFrom) ?>" class="form-input form-input--sm" />
        </div>

        <div class="blog-filter-field">
            <label for="filter-date-to" class="blog-filter-label"><?= sanitize(__('blog.common.filter_date_to')) ?></label>
            <input type="date" name="date_to" id="filter-date-to" value="<?= sanitize($dateTo) ?>" class="form-input form-input--sm" />
        </div>

        <div class="blog-filter-actions">
            <button type="submit" class="btn btn--primary btn--sm"><?= sanitize(__('blog.common.apply_filters')) ?></button>
            <?php if ($hasActiveFilters): ?>
                <a href="<?= sanitize(route('blog.index')) ?>" class="btn btn--outline btn--sm"><?= sanitize(__('blog.common.clear_filters')) ?></a>
            <?php endif; ?>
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
            <ul class="blog-widget__categories" role="list">
                <?php foreach ($categories as $cat): ?>
                    <li class="blog-widget__cat-item">
                        <a href="<?= sanitize(route('blog.category', ['slug' => $cat->getSlug()])) ?>" class="blog-widget__cat-link<?= ($activeCategory && $activeCategory->getId() === $cat->getId()) ? ' is-active' : '' ?>">
                            <span class="blog-widget__cat-dot" style="background-color: <?= sanitize($cat->getColor()) ?>;"></span>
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
                    <a href="<?= sanitize(route('blog.tag', ['slug' => $tag->getSlug()])) ?>" class="blog-tag blog-tag--<?= sanitize($tag->getStyle()->value) ?><?= ($activeTag && $activeTag->getId() === $tag->getId()) ? ' is-active' : '' ?>" style="--tag-color: <?= sanitize($tag->getColor()) ?>;">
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
                    $popRev = $pop->getLiveRevision() ?? $pop->getCurrentRevision();
                    if ($popRev === null) continue;
                    $popUrl = route('blog.show', ['slug' => $pop->getSlug()]);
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
        <?php if ($activeCategory === null && $activeTag === null && $activeAuthor === null && $search === '' && $currentPage === 1 && empty($dateFrom) && empty($dateTo)): ?>
            <?= \App\View\Components\ComponentRegistry::getInstance()->get('blog_slider')?->render() ?? '' ?>
        <?php endif; ?>

        <div class="blog-header-bar">
            <div class="blog-header-bar__title-wrap">
                <h1 class="blog-header-bar__title">
                    <?php if ($activeCategory !== null): ?>
                        <span class="blog-badge" style="background-color: <?= sanitize($activeCategory->getColor()) ?>20; color: <?= sanitize($activeCategory->getColor()) ?>;"><?= sanitize($activeCategory->getName()) ?></span>
                    <?php elseif ($activeTag !== null): ?>
                        <span class="blog-badge blog-badge--tag">#<?= sanitize($activeTag->getName()) ?></span>
                    <?php elseif ($activeAuthor !== null): ?>
                        <span class="blog-badge blog-badge--author"><i class="fa-solid fa-user-pen"></i> <?= sanitize($activeAuthor['username'] ?? '') ?></span>
                    <?php elseif ($search !== ''): ?>
                        <span><?= sanitize(__('blog.common.filter')) ?>: "<?= sanitize($search) ?>"</span>
                    <?php else: ?>
                        <span><?= sanitize(__('blog.nav.blog')) ?></span>
                    <?php endif; ?>
                </h1>
                <p class="blog-header-bar__count"><?= sanitize(__('blog.common.pagination_summary', ['count' => $totalCount])) ?></p>
            </div>

            <div class="blog-header-bar__actions">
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
            </div>
        </div>

        <div id="blog-filters-top-slot" class="blog-filters-top-slot">
            <?php if ($layoutMode === 'top'): ?>
                <?= $renderedForm ?>
            <?php endif; ?>
        </div>

        <?php if ($hasActiveFilters): ?>
            <div class="blog-active-filters" role="region" aria-label="<?= sanitize(__('blog.common.active_filters')) ?>">
                <span class="blog-active-filters__label"><?= sanitize(__('blog.common.active_filters')) ?>:</span>
                <div class="blog-active-filters__list">
                    <?php if ($search !== ''): ?>
                        <span class="badge badge-secondary blog-filter-badge">
                            "<?= sanitize($search) ?>" (<?= sanitize($scope) ?>)
                            <a href="<?= sanitize($buildUrl(['q' => null, 'page' => null])) ?>" class="blog-filter-badge__remove" aria-label="<?= sanitize(__('blog.common.clear_filters')) ?>"><i class="fa-solid fa-xmark"></i></a>
                        </span>
                    <?php endif; ?>
                    <?php if ($activeCategory !== null): ?>
                        <span class="badge badge-secondary blog-filter-badge">
                            <?= sanitize($activeCategory->getName()) ?>
                            <a href="<?= sanitize($buildUrl(['category' => null, 'page' => null])) ?>" class="blog-filter-badge__remove" aria-label="<?= sanitize(__('blog.common.clear_filters')) ?>"><i class="fa-solid fa-xmark"></i></a>
                        </span>
                    <?php endif; ?>
                    <?php if ($activeTag !== null): ?>
                        <span class="badge badge-secondary blog-filter-badge">
                            #<?= sanitize($activeTag->getName()) ?>
                            <a href="<?= sanitize($buildUrl(['tag' => null, 'page' => null])) ?>" class="blog-filter-badge__remove" aria-label="<?= sanitize(__('blog.common.clear_filters')) ?>"><i class="fa-solid fa-xmark"></i></a>
                        </span>
                    <?php endif; ?>
                    <?php if ($activeAuthor !== null): ?>
                        <span class="badge badge-secondary blog-filter-badge">
                            <?= sanitize($activeAuthor['username'] ?? '') ?>
                            <a href="<?= sanitize($buildUrl(['author' => null, 'page' => null])) ?>" class="blog-filter-badge__remove" aria-label="<?= sanitize(__('blog.common.clear_filters')) ?>"><i class="fa-solid fa-xmark"></i></a>
                        </span>
                    <?php endif; ?>
                    <?php if ($dateFrom !== ''): ?>
                        <span class="badge badge-secondary blog-filter-badge">
                            &ge; <?= sanitize($dateFrom) ?>
                            <a href="<?= sanitize($buildUrl(['date_from' => null, 'page' => null])) ?>" class="blog-filter-badge__remove" aria-label="<?= sanitize(__('blog.common.clear_filters')) ?>"><i class="fa-solid fa-xmark"></i></a>
                        </span>
                    <?php endif; ?>
                    <?php if ($dateTo !== ''): ?>
                        <span class="badge badge-secondary blog-filter-badge">
                            &le; <?= sanitize($dateTo) ?>
                            <a href="<?= sanitize($buildUrl(['date_to' => null, 'page' => null])) ?>" class="blog-filter-badge__remove" aria-label="<?= sanitize(__('blog.common.clear_filters')) ?>"><i class="fa-solid fa-xmark"></i></a>
                        </span>
                    <?php endif; ?>
                    <a href="<?= sanitize(route('blog.index')) ?>" class="blog-filter-clear-all"><?= sanitize(__('blog.common.clear_filters')) ?></a>
                </div>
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
                    <div class="blog-cards-grid">
                        <?php foreach ($posts as $post): ?>
                            <?php
                            $rev = $post->getLiveRevision() ?? $post->getCurrentRevision();
                            if ($rev === null) continue;
                            $postUrl = route('blog.show', ['slug' => $post->getSlug()]);
                            $cover = $rev->getCoverImagePath();
                            $author = $post->getAuthorData();
                            $categoriesList = $post->getCategories();
                            ?>
                            <article class="blog-card" data-post-id="<?= $post->getId() ?>">
                                <?php if ($cover): ?>
                                    <a href="<?= sanitize($postUrl) ?>" class="blog-card__cover-link" tabindex="-1">
                                        <img src="<?= sanitize($cover) ?>" alt="<?= sanitize($rev->getTitle()) ?>" class="blog-card__cover" loading="lazy" />
                                    </a>
                                <?php else: ?>
                                    <a href="<?= sanitize($postUrl) ?>" class="blog-card__cover-link blog-card__cover-link--placeholder" tabindex="-1">
                                        <i class="fa-solid fa-file-lines"></i>
                                    </a>
                                <?php endif; ?>

                                <div class="blog-card__body">
                                    <div class="blog-card__meta-top">
                                        <?php if (!empty($categoriesList)): ?>
                                            <?php foreach (array_slice($categoriesList, 0, 2) as $cat): ?>
                                                <a href="<?= sanitize(route('blog.category', ['slug' => $cat->getSlug()])) ?>" class="blog-card__category" style="background-color: <?= sanitize($cat->getColor()) ?>20; color: <?= sanitize($cat->getColor()) ?>;">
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
                                            <?php if (!empty($author['avatar'])): ?>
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
