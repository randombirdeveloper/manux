<?php

declare(strict_types=1);

$paginated = $paginated ?? null;
if ($paginated === null) {
    return;
}

$filters = $filters ?? $paginated->getFilters();
$isLoggedIn = (bool)($isLoggedIn ?? false);
$currentUser = $currentUser ?? null;
$items = $paginated->getItems();
$total = $paginated->getTotal();
$page = $paginated->getPage();
$lastPage = $paginated->getLastPage();

$isMine = (bool)($isMine ?? false);
$baseUrl = $isMine
    ? (function_exists('route') ? route('media.lists.mine') : '/lists/mine')
    : (function_exists('route') ? route('media.lists.index') : '/lists');

$queryParams = array_filter([
    'q' => $filters->getQuery(),
    'kind' => $filters->getKind() !== 'all' ? $filters->getKind() : null,
    'media' => $filters->getMediaProfile() !== 'all' ? $filters->getMediaProfile() : null,
    'visibility' => $filters->getVisibility() !== 'all' ? $filters->getVisibility() : null,
    'sort' => $filters->getSort() !== 'updated_desc' ? $filters->getSort() : null,
], static fn ($v): bool => $v !== null && $v !== '');

$buildUrl = static function (int $pageNum) use ($baseUrl, $queryParams): string {
    $params = array_merge($queryParams, ['page' => $pageNum]);
    return $baseUrl . '?' . http_build_query($params);
};
?>
<?php if (empty($items)): ?>
    <div class="media-discovery-empty">
        <i class="fa-solid fa-folder-open media-discovery-empty-icon" aria-hidden="true"></i>
        <h3 class="media-discovery-empty-title">
            <?= sanitize($isMine ? __('media.discovery.mine_empty_title') : __('media.discovery.empty_title')) ?>
        </h3>
        <p class="media-discovery-empty-desc">
            <?= sanitize($isMine ? __('media.discovery.mine_empty_desc') : __('media.discovery.empty_desc')) ?>
        </p>
        <?php if ($filters->hasActiveFilters()): ?>
            <a href="<?= sanitize($baseUrl) ?>" class="media-btn media-btn--secondary media-btn--sm" data-action="reset-filters">
                <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                <?= sanitize(__('media.discovery.reset_filters')) ?>
            </a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="media-discovery-grid" data-data-saver-region="true" aria-live="polite">
        <?php foreach ($items as $card): ?>
            <?php \App\Core\FileLoader::include(\App\Core\Path::app('Plugins/MediaLibraryPlugin/Resources/views/lists/partials/card.php'), [
                'card' => $card,
                'isLoggedIn' => $isLoggedIn,
                'currentUser' => $currentUser,
            ]); ?>
        <?php endforeach; ?>
    </div>

    <?php if ($lastPage > 1): ?>
        <nav class="pagination-nav media-discovery-pagination" aria-label="<?= sanitize(__('media.discovery.aria_filter_results')) ?>">
            <ul class="pagination">
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a href="<?= sanitize($buildUrl($page - 1)) ?>" class="page-link" rel="prev" data-page="<?= $page - 1 ?>" hx-get="<?= sanitize($buildUrl($page - 1)) ?>" hx-target="#mediaDiscoveryGridWrap" hx-push-url="true" hx-indicator="#mediaDiscoverySkeleton">
                            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                        </a>
                    </li>
                <?php else: ?>
                    <li class="page-item page-item--disabled" aria-disabled="true">
                        <span class="page-link">
                            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                        </span>
                    </li>
                <?php endif; ?>

                <?php for ($p = 1; $p <= $lastPage; $p++): ?>
                    <?php if ($p === 1 || $p === $lastPage || abs($p - $page) <= 2): ?>
                        <li class="page-item <?= $p === $page ? 'page-item--active' : '' ?>"<?= $p === $page ? ' aria-current="page"' : '' ?>>
                            <a href="<?= sanitize($buildUrl($p)) ?>" class="page-link" data-page="<?= $p ?>" hx-get="<?= sanitize($buildUrl($p)) ?>" hx-target="#mediaDiscoveryGridWrap" hx-push-url="true" hx-indicator="#mediaDiscoverySkeleton">
                                <?= $p ?>
                            </a>
                        </li>
                    <?php elseif (abs($p - $page) === 3): ?>
                        <li class="page-item page-item--disabled" aria-disabled="true">
                            <span class="page-link">&hellip;</span>
                        </li>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $lastPage): ?>
                    <li class="page-item">
                        <a href="<?= sanitize($buildUrl($page + 1)) ?>" class="page-link" rel="next" data-page="<?= $page + 1 ?>" hx-get="<?= sanitize($buildUrl($page + 1)) ?>" hx-target="#mediaDiscoveryGridWrap" hx-push-url="true" hx-indicator="#mediaDiscoverySkeleton">
                            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                        </a>
                    </li>
                <?php else: ?>
                    <li class="page-item page-item--disabled" aria-disabled="true">
                        <span class="page-link">
                            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                        </span>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    <?php endif; ?>
<?php endif; ?>
