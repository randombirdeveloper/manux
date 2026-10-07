<?php

declare(strict_types=1);

$state = (string)($state ?? 'initial');
$warning = (string)($warning ?? '');
$entireForumUrl = (string)($entireForumUrl ?? route('search.results'));
$scope = (string)($scope ?? 'forum');
$threadId = isset($threadId) && is_numeric($threadId) ? (int)$threadId : (isset($thread_id) && is_numeric($thread_id) ? (int)$thread_id : null);
?>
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
<?php endif; ?>
