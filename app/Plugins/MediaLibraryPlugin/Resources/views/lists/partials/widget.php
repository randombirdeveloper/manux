<?php

declare(strict_types=1);

$paginated = $paginated ?? null;
if ($paginated === null) {
    return;
}

$filters = $filters ?? $paginated->getFilters();
$props = $props ?? [];
$isLoggedIn = (bool)($isLoggedIn ?? false);
$currentUser = $currentUser ?? null;

$showHeader = (bool)($props['show_header'] ?? true);
$showStats = (bool)($props['show_stats'] ?? true);
$showSearch = (bool)($props['show_search'] ?? true);
$showFilters = (bool)($props['show_filters'] ?? true);
$showCreateCta = (bool)($props['show_create_cta'] ?? true);
$layoutMode = (string)($props['layout_mode'] ?? 'grid');

$capabilities = $paginated->getCapabilities();
$tierAvailable = (bool)($capabilities['tier_lists'] ?? true);
?>
<div class="media-discovery-container media-discovery-widget media-discovery-widget--<?= sanitize($layoutMode) ?>" data-widget="media-list-discovery">
    <?php if ($showHeader): ?>
        <div class="media-discovery-header">
            <div class="media-discovery-header-top">
                <div class="media-discovery-title-wrap">
                    <h2 class="media-discovery-title">
                        <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                        <?= sanitize(__('media.discovery.title')) ?>
                    </h2>
                    <p class="media-discovery-subtitle">
                        <?= sanitize(__('media.discovery.subtitle')) ?>
                    </p>
                </div>
                <div class="media-discovery-actions">
                    <?php if ($showStats): ?>
                        <span class="media-card-badge media-card-badge--static">
                            <?= sanitize(__('media.discovery.total_count', ['count' => (string)$paginated->getTotal()])) ?>
                        </span>
                    <?php endif; ?>
                    <?php if ($showCreateCta && $isLoggedIn): ?>
                        <a href="<?= sanitize(route('media.lists.mine')) ?>" class="media-btn media-btn--secondary media-btn--sm">
                            <i class="fa-solid fa-folder-user" aria-hidden="true"></i>
                            <?= sanitize(__('media.discovery.my_lists_btn')) ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($showSearch || $showFilters): ?>
                <div class="media-discovery-controls">
                    <?php if ($showSearch): ?>
                        <form method="GET" action="<?= sanitize(route('media.lists.index')) ?>" class="media-discovery-search-wrap">
                            <i class="fa-solid fa-magnifying-glass media-discovery-search-icon" aria-hidden="true"></i>
                            <input type="search"
                                name="q"
                                class="media-discovery-search-input"
                                placeholder="<?= sanitize(__('media.discovery.search_placeholder')) ?>"
                                value="<?= sanitize($filters->getQuery() ?? '') ?>"
                                autocomplete="off" />
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="media-discovery-grid-wrap" id="mediaDiscoveryGridWrap">
        <?php \App\Core\FileLoader::include(\App\Core\Path::app('Plugins/MediaLibraryPlugin/Resources/views/lists/partials/grid.php'), [
            'paginated' => $paginated,
            'filters' => $filters,
            'isLoggedIn' => $isLoggedIn,
            'currentUser' => $currentUser,
            'isMine' => false,
        ]); ?>
    </div>
</div>
