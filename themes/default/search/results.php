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
        <?php
        load_partial('search/partials/header-form', [
            'query' => $query,
            'scope' => $scope,
            'threadId' => $threadId,
            'categoryId' => $categoryId,
            'sort' => $sort,
            'categories' => $categories,
            'viewMode' => $viewMode,
            'searchAction' => $searchAction,
            'entireForumUrl' => $entireForumUrl,
            'state' => $state,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'author' => $author,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'hasSolution' => $hasSolution,
            'unanswered' => $unanswered,
            'hasAttachments' => $hasAttachments,
            'buildSearchUrl' => $buildSearchUrl,
        ]);
        ?>

        <div class="search-page__body">
            <?php
            load_partial('search/partials/status-states', [
                'state' => $state,
                'warning' => $warning,
                'entireForumUrl' => $entireForumUrl,
                'scope' => $scope,
                'threadId' => $threadId,
            ]);
            ?>

            <?php if (!in_array($state, ['thread_forbidden', 'error', 'invalid', 'initial', 'no_results'], true)): ?>
                <?php
                load_partial('search/partials/results-list', [
                    'results' => $results,
                    'viewMode' => $viewMode,
                    'query' => $query,
                    'highlightMatch' => $highlightMatch,
                ]);
                ?>

                <?php
                load_partial('search/partials/pagination', [
                    'totalPages' => $totalPages,
                    'page' => $page,
                    'buildSearchUrl' => $buildSearchUrl,
                ]);
                ?>
            <?php endif; ?>
        </div>
    </div>
</div>
