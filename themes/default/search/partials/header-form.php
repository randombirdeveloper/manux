<?php

declare(strict_types=1);

$query = (string)($query ?? '');
$scope = (string)($scope ?? 'forum');
$threadId = isset($threadId) && is_numeric($threadId) ? (int)$threadId : (isset($thread_id) && is_numeric($thread_id) ? (int)$thread_id : null);
$categoryId = isset($categoryId) && is_numeric($categoryId) ? (int)$categoryId : (isset($category_id) && is_numeric($category_id) ? (int)$category_id : null);
$sort = (string)($sort ?? ($scope === 'thread' ? 'oldest' : 'relevance'));
$categories = (array)($categories ?? []);
$viewMode = (string)($viewMode ?? ($view ?? 'compact'));
$searchAction = (string)($searchAction ?? route('search.results'));
$entireForumUrl = (string)($entireForumUrl ?? route('search.results'));
$state = (string)($state ?? ($query === '' ? 'initial' : 'results'));
$total = (int)($total ?? 0);
$page = (int)($page ?? 1);
$perPage = (int)($perPage ?? ($per_page ?? 20));
$author = (string)($author ?? '');
$dateFrom = (string)($dateFrom ?? ($date_from ?? ''));
$dateTo = (string)($dateTo ?? ($date_to ?? ''));
$hasSolution = !empty($hasSolution ?? $has_solution);
$unanswered = !empty($unanswered);
$hasAttachments = !empty($hasAttachments ?? $has_attachments);

$buildSearchUrl = isset($buildSearchUrl) && is_callable($buildSearchUrl) ? $buildSearchUrl : static fn (array $overrides = []): string => '';
?>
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
                    <div class="search-filter-group search-filter-group--category input-icon-wrapper">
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

                <div class="search-filters__bar">
                    <button type="button" class="btn btn--outline btn--sm search-filter-toggle" id="search-filter-toggle" aria-expanded="false" aria-controls="search-advanced-filters">
                        <i class="fa-solid fa-sliders mr-1" aria-hidden="true"></i>
                        <span><?= sanitize((string)__('search_engine.filter_filters')) ?></span>
                    </button>

                    <div class="search-filter-group search-filter-group--sort input-icon-wrapper">
                        <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-arrow-down-short-wide"></i></span>
                        <label for="search-filter-sort" class="sr-only"><?= sanitize((string)__('search_engine.sort_label')) ?></label>
                        <select name="sort" id="search-filter-sort" class="search-filter-select input-with-icon">
                            <option value="relevance" <?= $sort === 'relevance' ? 'selected' : '' ?>><?= sanitize((string)__('search_engine.sort_relevance')) ?></option>
                            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>><?= sanitize((string)__('search_engine.sort_newest')) ?></option>
                            <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>><?= sanitize((string)__('search_engine.sort_oldest')) ?></option>
                        </select>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php
        load_partial('search/partials/advanced-filters', [
            'author' => $author,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'hasSolution' => $hasSolution,
            'unanswered' => $unanswered,
            'hasAttachments' => $hasAttachments,
            'searchAction' => $searchAction,
            'query' => $query,
        ]);
?>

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
