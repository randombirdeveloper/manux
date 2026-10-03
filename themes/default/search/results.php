<?php

declare(strict_types=1);

$query = (string)($query ?? '');
$scope = (string)($scope ?? 'forum');
$threadId = isset($thread_id) && is_numeric($thread_id) ? (int)$thread_id : null;
$categoryId = isset($category_id) && is_numeric($category_id) ? (int)$category_id : null;
$sort = (string)($sort ?? ($scope === 'thread' ? 'oldest' : 'relevance'));
$results = (array)($results ?? []);
$total = (int)($total ?? 0);
$page = (int)($page ?? 1);
$perPage = (int)($perPage ?? ($per_page ?? 20));
$totalPages = (int)($totalPages ?? ($total_pages ?? 0));
$categories = (array)($categories ?? []);
$state = (string)($state ?? ($query === '' ? 'initial' : 'results'));
$error = (string)($error ?? '');
$warning = (string)($warning ?? '');

$author = (string)($author ?? '');
$dateFrom = (string)($date_from ?? '');
$dateTo = (string)($date_to ?? '');
$hasSolution = !empty($has_solution);
$unanswered = !empty($unanswered);
$hasAttachments = !empty($has_attachments);
$viewMode = (string)($view ?? ($view_mode ?? 'compact'));

$searchAction = route('search.results');

$entireForumUrl = $searchAction;
$entireForumParams = [];
if ($query !== '') {
    $entireForumParams['q'] = $query;
}
$entireForumParams['scope'] = 'forum';
if (!empty($entireForumParams)) {
    $entireForumUrl .= '?' . http_build_query($entireForumParams);
}

$buildSearchUrl = static function (array $overrides = []) use ($searchAction, $query, $scope, $threadId, $categoryId, $sort, $author, $dateFrom, $dateTo, $hasSolution, $unanswered, $hasAttachments, $viewMode): string {
    $params = [];
    if (isset($_GET['lang']) && is_string($_GET['lang'])) {
        $params['lang'] = $_GET['lang'];
    }
    if ($query !== '') {
        $params['q'] = $query;
    }
    $params['scope'] = $scope;
    if ($scope === 'thread' && $threadId !== null && $threadId > 0) {
        $params['thread_id'] = $threadId;
    }
    if ($categoryId !== null && $categoryId > 0 && $scope === 'forum') {
        $params['category_id'] = $categoryId;
    }
    if ($sort !== '' && $sort !== ($scope === 'thread' ? 'oldest' : 'relevance')) {
        $params['sort'] = $sort;
    }
    if ($author !== '') {
        $params['author'] = $author;
    }
    if ($dateFrom !== '') {
        $params['date_from'] = $dateFrom;
    }
    if ($dateTo !== '') {
        $params['date_to'] = $dateTo;
    }
    if ($hasSolution) {
        $params['has_solution'] = '1';
    }
    if ($unanswered) {
        $params['unanswered'] = '1';
    }
    if ($hasAttachments) {
        $params['has_attachments'] = '1';
    }
    if ($viewMode !== 'compact') {
        $params['view'] = $viewMode;
    }

    foreach ($overrides as $k => $v) {
        if ($v === null) {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }

    return $searchAction . (!empty($params) ? '?' . http_build_query($params) : '');
};

$highlightMatch = static function (string $text, string $searchQuery): string {
    $escapedText = sanitize($text);
    $cleanQuery = trim($searchQuery);
    if ($cleanQuery === '') {
        return $escapedText;
    }

    $escapedQuery = preg_quote($cleanQuery, '/');
    return (string)preg_replace('/(' . $escapedQuery . ')/iu', '<mark>$1</mark>', $escapedText);
};
?>
<div class="site-container py-4">
    <div class="search-page__breadcrumb mb-4">
        <?php
        load_partial('breadcrumbs', [
            'breadcrumbs' => [
                [
                    'label' => (string)__('theme.breadcrumbs.home'),
                    'url' => route('forum.index'),
                    'active' => false,
                ],
                [
                    'label' => (string)__('search_engine.title'),
                    'url' => '',
                    'active' => true,
                ],
            ],
        ]);
        ?>
    </div>
    <div class="search-page">
        <div class="search-page__header">
            <h1 class="search-page__title">
                <?= sanitize((string)__('search_engine.title')) ?>
            </h1>
            <p class="search-page__subtitle">
                <?= sanitize((string)__('search_engine.search_subtitle')) ?>
            </p>

            <form action="<?= sanitize($searchAction) ?>" method="GET" class="search-form" data-error-empty="<?= sanitize((string)__('search_engine.empty_query_warning')) ?>" role="search">
                <input type="hidden" name="view" value="<?= sanitize($viewMode) ?>" />
                <div class="search-form__bar">
                    <div class="search-form__field">
                        <i class="fa-solid fa-magnifying-glass search-form__field-icon" aria-hidden="true"></i>
                        <input type="search"
                               name="q"
                               id="search-page-input"
                               value="<?= sanitize($query) ?>"
                               placeholder="<?= sanitize((string)($scope === 'thread' ? __('search_engine.search_thread_placeholder') : __('search_engine.search_forum_placeholder'))) ?>"
                               class="search-form__input"
                               autocomplete="off"
                               aria-label="<?= sanitize((string)__('search_engine.search_label')) ?>"
                               required />
                        <?php if ($query !== ''): ?>
                            <a href="<?= sanitize($buildSearchUrl(['q' => null, 'page' => null])) ?>"
                               class="search-form__clear"
                               title="<?= sanitize((string)__('search_engine.clear_search')) ?>"
                               aria-label="<?= sanitize((string)__('search_engine.clear_search')) ?>">
                                <i class="fa-solid fa-xmark"></i>
                            </a>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn--primary search-form__submit">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <span><?= sanitize((string)__('search_engine.search_button')) ?></span>
                    </button>
                </div>

                <div class="search-filters">
                    <?php if ($scope === 'thread' && $threadId !== null && $threadId > 0): ?>
                        <input type="hidden" name="scope" value="thread" />
                        <input type="hidden" name="thread_id" value="<?= $threadId ?>" />
                        <span class="badge badge--neutral">
                            <?= sanitize((string)__('search_engine.scope_thread')) ?>
                        </span>
                        <a href="<?= sanitize($entireForumUrl) ?>" class="text-xs text-primary font-medium">
                            <i class="fa-solid fa-globe mr-1"></i><?= sanitize((string)__('search_engine.search_entire_forum')) ?>
                        </a>
                    <?php elseif ($scope === 'blog'): ?>
                        <input type="hidden" name="scope" value="blog" />
                        <span class="badge badge--neutral">
                            <?= sanitize((string)__('search_engine.scope_blog')) ?>
                        </span>
                        <a href="<?= sanitize($entireForumUrl) ?>" class="text-xs text-primary font-medium">
                            <i class="fa-solid fa-globe mr-1"></i><?= sanitize((string)__('search_engine.search_entire_forum')) ?>
                        </a>
                    <?php else: ?>
                        <input type="hidden" name="scope" value="forum" />
                        <?php if (!empty($categories)): ?>
                            <div class="search-filter-group input-icon-wrapper">
                                <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-folder"></i></span>
                                <label for="search-filter-category" class="sr-only"><?= sanitize((string)__('search_engine.categories_filter')) ?></label>
                                <select name="category_id" id="search-filter-category" class="search-filter-select input-with-icon">
                                    <option value=""><?= sanitize((string)__('search_engine.all_categories')) ?></option>
                                    <?php foreach ($categories as $cat): ?>
                                        <?php $catId = (int)($cat['id'] ?? 0); ?>
                                        <option value="<?= $catId ?>" <?= $categoryId === $catId ? 'selected' : '' ?>>
                                            <?= sanitize((string)($cat['name'] ?? '')) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="search-filter-group input-icon-wrapper">
                            <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-arrow-down-short-wide"></i></span>
                            <label for="search-filter-sort" class="sr-only"><?= sanitize((string)__('search_engine.sort_label')) ?></label>
                            <select name="sort" id="search-filter-sort" class="search-filter-select input-with-icon">
                                <option value="relevance" <?= $sort === 'relevance' ? 'selected' : '' ?>><?= sanitize((string)__('search_engine.sort_relevance')) ?></option>
                                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>><?= sanitize((string)__('search_engine.sort_newest')) ?></option>
                                <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>><?= sanitize((string)__('search_engine.sort_oldest')) ?></option>
                            </select>
                        </div>

                        <button type="button" class="btn btn--outline btn--sm search-filter-toggle" id="search-filter-toggle" aria-expanded="false" aria-controls="search-advanced-filters">
                            <i class="fa-solid fa-sliders mr-1" aria-hidden="true"></i>
                            <span><?= sanitize((string)__('search_engine.filter_filters')) ?></span>
                        </button>
                    <?php endif; ?>
                </div>

                <div class="search-advanced-filters" id="search-advanced-filters" hidden>
                    <div class="search-advanced-filters__grid">
                        <div class="search-field-group">
                            <label for="search-filter-author" class="search-field-label"><?= sanitize((string)__('search_engine.filter_author')) ?></label>
                            <div class="input-icon-wrapper">
                                <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-user"></i></span>
                                <input type="text" name="author" id="search-filter-author" value="<?= sanitize($author) ?>" class="search-filter-input input-with-icon" />
                            </div>
                        </div>
                        <div class="search-field-group">
                            <label for="search-filter-date-from" class="search-field-label"><?= sanitize((string)__('search_engine.filter_date_from')) ?></label>
                            <div class="input-icon-wrapper">
                                <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-calendar-days"></i></span>
                                <input type="date" name="date_from" id="search-filter-date-from" value="<?= sanitize($dateFrom) ?>" class="search-filter-input input-with-icon" />
                            </div>
                        </div>
                        <div class="search-field-group">
                            <label for="search-filter-date-to" class="search-field-label"><?= sanitize((string)__('search_engine.filter_date_to')) ?></label>
                            <div class="input-icon-wrapper">
                                <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-calendar-days"></i></span>
                                <input type="date" name="date_to" id="search-filter-date-to" value="<?= sanitize($dateTo) ?>" class="search-filter-input input-with-icon" />
                            </div>
                        </div>
                    </div>
                    <div class="search-advanced-filters__checkboxes">
                        <label class="search-checkbox-label">
                            <input type="checkbox" name="has_solution" value="1" class="form-checkbox" <?= $hasSolution ? 'checked' : '' ?> />
                            <span><?= sanitize((string)__('search_engine.filter_has_solution')) ?></span>
                        </label>
                        <label class="search-checkbox-label">
                            <input type="checkbox" name="unanswered" value="1" class="form-checkbox" <?= $unanswered ? 'checked' : '' ?> />
                            <span><?= sanitize((string)__('search_engine.filter_unanswered')) ?></span>
                        </label>
                        <label class="search-checkbox-label">
                            <input type="checkbox" name="has_attachments" value="1" class="form-checkbox" <?= $hasAttachments ? 'checked' : '' ?> />
                            <span><?= sanitize((string)__('search_engine.filter_has_attachments')) ?></span>
                        </label>
                    </div>
                    <div class="search-advanced-filters__actions">
                        <button type="submit" class="btn btn--primary btn--sm">
                            <i class="fa-solid fa-check mr-1" aria-hidden="true"></i>
                            <span><?= sanitize((string)__('search_engine.filter_apply')) ?></span>
                        </button>
                        <a href="<?= sanitize($searchAction . '?q=' . urlencode($query)) ?>" class="btn btn--ghost btn--sm">
                            <span><?= sanitize((string)__('search_engine.filter_reset')) ?></span>
                        </a>
                    </div>
                </div>

                <?php if ($query !== '' && $state === 'results'): ?>
                    <?php
                    $from = max(1, ($page - 1) * $perPage + 1);
                    $to = min($total, $page * $perPage);
                    ?>
                    <div class="search-meta">
                        <div class="search-meta__count">
                            <?= sanitize((string)__('search_engine.results_range', [
                                'query' => $query,
                                'total' => (string)$total,
                                'from' => (string)$from,
                                'to' => (string)$to,
                            ])) ?>
                        </div>
                        <div class="search-view-switch" role="group" aria-label="<?= sanitize((string)__('search_engine.view_mode')) ?>">
                            <a href="<?= sanitize($buildSearchUrl(['view' => 'compact'])) ?>" class="btn btn--icon btn--sm <?= $viewMode === 'compact' ? 'btn--primary' : 'btn--outline' ?>" title="<?= sanitize((string)__('search_engine.view_compact')) ?>" aria-label="<?= sanitize((string)__('search_engine.view_compact')) ?>">
                                <i class="fa-solid fa-bars" aria-hidden="true"></i>
                            </a>
                            <a href="<?= sanitize($buildSearchUrl(['view' => 'card'])) ?>" class="btn btn--icon btn--sm <?= $viewMode === 'card' ? 'btn--primary' : 'btn--outline' ?>" title="<?= sanitize((string)__('search_engine.view_card')) ?>" aria-label="<?= sanitize((string)__('search_engine.view_card')) ?>">
                                <i class="fa-solid fa-table-cells-large" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <div class="search-page__body">
            <?php if ($warning !== ''): ?>
                <div class="mb-4">
                    <?= render_status_card([
                        'variant' => 'warning',
                        'icon' => 'fa-solid fa-circle-info',
                        'message' => (string)__('search_engine.scope_changed_warning'),
                    ]) ?>
                </div>
            <?php endif; ?>

            <?php if ($state === 'thread_forbidden'): ?>
                <?= render_status_card([
                    'variant' => 'danger',
                    'class' => 'search-status-card search-status-card--danger',
                    'icon' => 'fa-solid fa-lock',
                    'title' => (string)__('search_engine.thread_not_accessible'),
                    'message' => (string)__('search_engine.scope_changed_warning'),
                    'actions' => [
                        [
                            'label' => (string)__('search_engine.search_entire_forum'),
                            'url' => $entireForumUrl,
                            'class' => 'btn btn--primary btn--sm',
                            'icon' => 'fa-solid fa-globe',
                        ]
                    ]
                ]) ?>
            <?php elseif ($state === 'error'): ?>
                <?= render_status_card([
                    'variant' => 'danger',
                    'class' => 'search-status-card search-status-card--danger',
                    'icon' => 'fa-solid fa-triangle-exclamation',
                    'title' => (string)__('search_engine.search_failed'),
                    'message' => (string)__('search_engine.service_unavailable'),
                ]) ?>
            <?php elseif ($state === 'invalid'): ?>
                <?= render_status_card([
                    'variant' => 'warning',
                    'class' => 'search-status-card search-status-card--warning',
                    'icon' => 'fa-solid fa-circle-exclamation',
                    'title' => (string)__('search_engine.invalid_query'),
                    'message' => (string)__('search_engine.empty_query_warning'),
                ]) ?>
            <?php elseif ($state === 'initial'): ?>
                <?= render_status_card([
                    'variant' => 'neutral',
                    'class' => 'search-status-card',
                    'icon' => 'fa-solid fa-magnifying-glass',
                    'title' => (string)__('search_engine.title'),
                    'message' => (string)__('search_engine.empty_query_warning'),
                ]) ?>
            <?php elseif ($state === 'no_results'): ?>
                <?php
                $noResultsActions = [];
                if ($scope === 'thread' && $threadId !== null && $threadId > 0) {
                    $noResultsActions[] = [
                        'label' => (string)__('search_engine.search_entire_forum'),
                        'url' => $entireForumUrl,
                        'class' => 'btn btn--outline btn--sm',
                        'icon' => 'fa-solid fa-globe',
                    ];
                }
                ?>
                <?= render_status_card([
                    'variant' => 'neutral',
                    'class' => 'search-status-card',
                    'icon' => 'fa-solid fa-magnifying-glass',
                    'title' => (string)__('search_engine.no_results_title'),
                    'message' => (string)__('search_engine.no_results_desc'),
                    'actions' => $noResultsActions,
                ]) ?>
            <?php else: ?>
                <div class="search-results-list search-results-list--<?= $viewMode === 'card' ? 'card' : 'compact' ?>">
                    <?php foreach ($results as $item): ?>
                        <?php
                        $itemTitle = \App\Services\TextPresenter::normalizeTitle((string)($item['title'] ?? ''));
                        $itemSnippet = (string)($item['snippet'] ?? '');
                        $itemAuthor = \App\Services\TextPresenter::safeText((string)($item['author_name'] ?? ''));
                        $itemCreatedAt = (string)($item['created_at'] ?? '');
                        $itemDate = function_exists('format_localized_date') ? format_localized_date($itemCreatedAt) : substr($itemCreatedAt, 0, 10);
                        $itemUrl = (string)($item['target_url'] ?? '#');
                        $itemCategory = \App\Services\TextPresenter::safeText((string)($item['category_name'] ?? ''));
                        $itemType = (string)($item['type'] ?? 'thread');
                        $matchingPostId = isset($item['matching_post_id']) && is_numeric($item['matching_post_id']) ? (int)$item['matching_post_id'] : null;
                        $itemPostNumber = isset($item['post_number']) && is_numeric($item['post_number']) ? (int)$item['post_number'] : 0;
                        ?>
                        <article class="search-result-card">
                            <div class="search-result-card__header">
                                <div class="search-result-card__title-row">
                                    <?php if ($itemType === 'post' || $matchingPostId !== null): ?>
                                        <span class="badge badge--neutral">
                                            <i class="fa-regular fa-comment mr-1" aria-hidden="true"></i><?= sanitize((string)__('admin.analytics.posts')) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge--primary">
                                            <i class="fa-solid fa-layer-group mr-1" aria-hidden="true"></i><?= sanitize((string)__('admin.nav.topics')) ?>
                                        </span>
                                    <?php endif; ?>
                                    <h2 class="search-result-card__title">
                                        <a href="<?= sanitize($itemUrl) ?>">
                                            <?= $itemTitle ?>
                                        </a>
                                    </h2>
                                </div>
                                <?php if ($itemCategory !== ''): ?>
                                    <span class="badge badge--ghost">
                                        <i class="fa-solid fa-folder mr-1" aria-hidden="true"></i>
                                        <span><?= $itemCategory ?></span>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php if ($itemSnippet !== ''): ?>
                                <p class="search-result-card__snippet">
                                    <?= $highlightMatch($itemSnippet, $query) ?>
                                </p>
                            <?php endif; ?>

                            <div class="search-result-card__footer">
                                <div class="search-result-card__meta">
                                    <span class="search-result-card__author">
                                        <i class="fa-regular fa-user" aria-hidden="true"></i>
                                        <span><?= $itemAuthor ?></span>
                                    </span>
                                    <time datetime="<?= sanitize($itemCreatedAt) ?>" class="inline-flex items-center gap-1">
                                        <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                        <span><?= sanitize($itemDate) ?></span>
                                    </time>
                                    <?php if ($itemType === 'post' && $itemPostNumber > 0): ?>
                                        <span class="text-primary font-medium">
                                            <?= sanitize((string)__('search_engine.in_post', ['number' => (string)$itemPostNumber])) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div>
                                    <a href="<?= sanitize($itemUrl) ?>" class="search-result-card__action-btn">
                                        <?php if ($itemType === 'post' || $matchingPostId !== null): ?>
                                            <span><?= sanitize((string)__('search_engine.jump_to_post')) ?></span>
                                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                        <?php elseif ($itemType === 'blog'): ?>
                                            <span><?= sanitize((string)__('blog.read_more')) ?></span>
                                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                        <?php else: ?>
                                            <span><?= sanitize((string)__('search_engine.view_thread')) ?></span>
                                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                                        <?php endif; ?>
                                    </a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="search-pagination" aria-label="<?= sanitize((string)__('admin.nav.topics')) ?>">
                        <?php if ($page > 1): ?>
                            <a href="<?= sanitize($buildSearchUrl(['page' => $page - 1])) ?>" class="btn btn--sm btn--outline">
                                <i class="fa-solid fa-chevron-left mr-1" aria-hidden="true"></i>
                                <span><?= sanitize((string)__('messages.previous')) ?></span>
                            </a>
                        <?php endif; ?>

                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <?php if ($p === 1 || $p === $totalPages || abs($p - $page) <= 2): ?>
                                <a href="<?= sanitize($buildSearchUrl(['page' => $p])) ?>"
                                   class="btn btn--sm <?= $p === $page ? 'btn--primary' : 'btn--outline' ?>"
                                   <?= $p === $page ? 'aria-current="page"' : '' ?>>
                                    <?= $p ?>
                                </a>
                            <?php elseif (abs($p - $page) === 3): ?>
                                <span class="text-xs text-dark-muted px-1">&hellip;</span>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="<?= sanitize($buildSearchUrl(['page' => $page + 1])) ?>" class="btn btn--sm btn--outline">
                                <span><?= sanitize((string)__('messages.next')) ?></span>
                                <i class="fa-solid fa-chevron-right ml-1" aria-hidden="true"></i>
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
