<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()
    ->enqueue('media_library_css')
    ->enqueue('media_library_js');

$paginated = $paginated ?? null;
if ($paginated === null) {
    return;
}

$filters = $filters ?? $paginated->getFilters();
$isLoggedIn = (bool)($isLoggedIn ?? false);
$currentUser = $currentUser ?? null;

$capabilities = $paginated->getCapabilities();
$tierAvailable = (bool)($capabilities['tier_lists'] ?? true);
$activeKind = $filters->getKind();
$activeMedia = $filters->getMediaProfile();
$activeVisibility = $filters->getVisibility();
$activeSort = $filters->getSort();
?>
<meta name="robots" content="noindex,follow" />

<div class="media-page media-discovery-container" data-discovery-root data-mine-mode="true" data-api-url="<?= sanitize(route('api.v1.lists.index')) ?>" data-index-url="<?= sanitize(route('media.lists.mine')) ?>">
    <div class="media-discovery-header">
        <div class="media-discovery-header-top">
            <div class="media-discovery-title-wrap">
                <h1 class="media-discovery-title">
                    <i class="fa-solid fa-folder-user" aria-hidden="true"></i>
                    <?= sanitize(__('media.discovery.mine_title')) ?>
                </h1>
                <p class="media-discovery-subtitle">
                    <?= sanitize(__('media.discovery.mine_subtitle')) ?>
                </p>
            </div>
            <div class="media-discovery-actions">
                <a href="<?= sanitize(route('media.lists.index')) ?>" class="media-btn media-btn--secondary">
                    <i class="fa-solid fa-compass" aria-hidden="true"></i>
                    <?= sanitize(__('media.discovery.back_to_discovery')) ?>
                </a>
                <button type="button" class="media-btn media-btn--primary" data-action="open-create-modal">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>
                    <?= sanitize(__('media.discovery.create_collection')) ?>
                </button>
                <?php if ($tierAvailable): ?>
                    <a href="<?= sanitize(route('media.tierlists.create')) ?>" class="media-btn media-btn--secondary">
                        <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                        <?= sanitize(__('media.discovery.create_tierlist')) ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <div class="media-discovery-tabs" role="tablist">
            <a href="<?= sanitize(route('media.lists.mine', array_filter(['kind' => 'all', 'q' => $filters->getQuery(), 'media' => $activeMedia !== 'all' ? $activeMedia : null, 'sort' => $activeSort !== 'updated_desc' ? $activeSort : null]))) ?>"
               class="media-discovery-tab <?= $activeKind === 'all' ? 'is-active' : '' ?>"
               role="tab"
               aria-selected="<?= $activeKind === 'all' ? 'true' : 'false' ?>"
               data-action="filter-kind"
               data-kind="all"
               hx-get="<?= sanitize(route('media.lists.mine', array_filter(['kind' => 'all', 'q' => $filters->getQuery(), 'media' => $activeMedia !== 'all' ? $activeMedia : null, 'sort' => $activeSort !== 'updated_desc' ? $activeSort : null]))) ?>"
               hx-target="#mediaDiscoveryGridWrap"
               hx-push-url="true"
               hx-indicator="#mediaDiscoverySkeleton">
                <i class="fa-solid fa-table-cells-large" aria-hidden="true"></i>
                <?= sanitize(__('media.discovery.tab_all')) ?>
            </a>

            <a href="<?= sanitize(route('media.lists.mine', array_filter(['kind' => 'collection', 'q' => $filters->getQuery(), 'media' => $activeMedia !== 'all' ? $activeMedia : null, 'sort' => $activeSort !== 'updated_desc' ? $activeSort : null]))) ?>"
               class="media-discovery-tab <?= $activeKind === 'collection' ? 'is-active' : '' ?>"
               role="tab"
               aria-selected="<?= $activeKind === 'collection' ? 'true' : 'false' ?>"
               data-action="filter-kind"
               data-kind="collection"
               hx-get="<?= sanitize(route('media.lists.mine', array_filter(['kind' => 'collection', 'q' => $filters->getQuery(), 'media' => $activeMedia !== 'all' ? $activeMedia : null, 'sort' => $activeSort !== 'updated_desc' ? $activeSort : null]))) ?>"
               hx-target="#mediaDiscoveryGridWrap"
               hx-push-url="true"
               hx-indicator="#mediaDiscoverySkeleton">
                <i class="fa-solid fa-list-check" aria-hidden="true"></i>
                <?= sanitize(__('media.discovery.tab_collections')) ?>
            </a>

            <?php if ($tierAvailable): ?>
                <a href="<?= sanitize(route('media.lists.mine', array_filter(['kind' => 'tier', 'q' => $filters->getQuery(), 'media' => $activeMedia !== 'all' ? $activeMedia : null, 'sort' => $activeSort !== 'updated_desc' ? $activeSort : null]))) ?>"
                   class="media-discovery-tab <?= $activeKind === 'tier' ? 'is-active' : '' ?>"
                   role="tab"
                   aria-selected="<?= $activeKind === 'tier' ? 'true' : 'false' ?>"
                   data-action="filter-kind"
                   data-kind="tier"
                   hx-get="<?= sanitize(route('media.lists.mine', array_filter(['kind' => 'tier', 'q' => $filters->getQuery(), 'media' => $activeMedia !== 'all' ? $activeMedia : null, 'sort' => $activeSort !== 'updated_desc' ? $activeSort : null]))) ?>"
                   hx-target="#mediaDiscoveryGridWrap"
                   hx-push-url="true"
                   hx-indicator="#mediaDiscoverySkeleton">
                    <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                    <?= sanitize(__('media.discovery.tab_tierlists')) ?>
                </a>
            <?php endif; ?>
        </div>

        <div class="media-discovery-controls">
            <div class="media-discovery-search-wrap">
                <i class="fa-solid fa-magnifying-glass media-discovery-search-icon" aria-hidden="true"></i>
                <input type="search"
                       id="mediaDiscoverySearchInput"
                       class="media-discovery-search-input"
                       placeholder="<?= sanitize(__('media.discovery.search_placeholder')) ?>"
                       value="<?= sanitize($filters->getQuery() ?? '') ?>"
                       autocomplete="off"
                       data-action="search-lists" />
                <button type="button" class="media-discovery-search-clear <?= !empty($filters->getQuery()) ? 'is-visible' : '' ?>" data-action="clear-search" aria-label="<?= sanitize(__('media.common.delete')) ?>">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <div class="media-discovery-filter-group">
                <select id="mediaFilterProfile" class="media-discovery-select" data-action="filter-change" data-param="media" aria-label="<?= sanitize(__('media.discovery.filter_media')) ?>">
                    <option value="all" <?= $activeMedia === 'all' ? 'selected' : '' ?>><?= sanitize(__('media.discovery.media_all')) ?></option>
                    <option value="anime" <?= $activeMedia === 'anime' ? 'selected' : '' ?>><?= sanitize(__('media.discovery.media_anime')) ?></option>
                    <option value="manga" <?= $activeMedia === 'manga' ? 'selected' : '' ?>><?= sanitize(__('media.discovery.media_manga')) ?></option>
                    <option value="mixed" <?= $activeMedia === 'mixed' ? 'selected' : '' ?>><?= sanitize(__('media.discovery.media_mixed')) ?></option>
                </select>

                <select id="mediaFilterVisibility" class="media-discovery-select" data-action="filter-change" data-param="visibility" aria-label="<?= sanitize(__('media.discovery.filter_visibility')) ?>">
                    <option value="all" <?= $activeVisibility === 'all' ? 'selected' : '' ?>><?= sanitize(__('media.discovery.visibility_all')) ?></option>
                    <option value="public" <?= $activeVisibility === 'public' ? 'selected' : '' ?>><?= sanitize(__('media.discovery.visibility_public')) ?></option>
                    <option value="friends_only" <?= $activeVisibility === 'friends_only' ? 'selected' : '' ?>><?= sanitize(__('media.discovery.visibility_friends')) ?></option>
                    <option value="private" <?= $activeVisibility === 'private' ? 'selected' : '' ?>><?= sanitize(__('media.visibility.private')) ?></option>
                </select>

                <select id="mediaFilterSort" class="media-discovery-select" data-action="filter-change" data-param="sort" aria-label="<?= sanitize(__('media.discovery.filter_sort')) ?>">
                    <option value="updated_desc" <?= $activeSort === 'updated_desc' ? 'selected' : '' ?>><?= sanitize(__('media.discovery.sort_updated')) ?></option>
                    <option value="created_desc" <?= $activeSort === 'created_desc' ? 'selected' : '' ?>><?= sanitize(__('media.discovery.sort_created')) ?></option>
                    <option value="likes_desc" <?= $activeSort === 'likes_desc' ? 'selected' : '' ?>><?= sanitize(__('media.discovery.sort_likes')) ?></option>
                    <option value="items_desc" <?= $activeSort === 'items_desc' ? 'selected' : '' ?>><?= sanitize(__('media.discovery.sort_items')) ?></option>
                </select>
            </div>
        </div>

        <div class="media-header-flex">
            <span class="media-card-badge media-card-badge--static" id="mediaDiscoveryTotalCount">
                <?= sanitize(__('media.discovery.total_count', ['count' => (string)$paginated->getTotal()])) ?>
            </span>
            <?php if ($filters->hasActiveFilters()): ?>
                <a href="<?= sanitize(route('media.lists.mine')) ?>" class="media-btn media-btn--secondary media-btn--sm" data-action="reset-filters">
                    <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                    <?= sanitize(__('media.discovery.reset_filters')) ?>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="media-discovery-grid media-discovery-skeleton hidden" id="mediaDiscoverySkeleton" aria-hidden="true" role="status" aria-label="<?= sanitize(__('media.discovery.aria_loading')) ?>">
        <?php for ($i = 0; $i < 8; $i++): ?>
            <div class="media-skeleton-card">
                <div class="media-skeleton-box" style="height: 169px; width: 100%;"></div>
                <div style="padding: 1rem; display: flex; flex-direction: column; gap: 0.5rem;">
                    <div class="media-skeleton-box" style="height: 1.25rem; width: 80%; border-radius: 4px;"></div>
                    <div class="media-skeleton-box" style="height: 0.875rem; width: 60%; border-radius: 4px;"></div>
                    <div class="media-skeleton-box" style="height: 0.75rem; width: 40%; border-radius: 4px; margin-top: 0.5rem;"></div>
                </div>
            </div>
        <?php endfor; ?>
    </div>

    <div class="media-discovery-grid-wrap" id="mediaDiscoveryGridWrap">
        <?php \App\Core\FileLoader::include(\App\Core\Path::app('Plugins/MediaLibraryPlugin/Resources/views/lists/partials/grid.php'), [
            'paginated' => $paginated,
            'filters' => $filters,
            'isLoggedIn' => $isLoggedIn,
            'currentUser' => $currentUser,
            'isMine' => true,
        ]); ?>
    </div>
</div>

<div class="media-modal-backdrop hidden" id="createListModal" hidden data-media-config data-collections-url="<?= sanitize(route('api.v1.collections.index')) ?>">
    <div class="media-modal-content">
        <div class="media-modal-header">
            <h3 class="media-modal-title"><?= sanitize(__('media.common.create')) ?></h3>
            <button type="button" class="media-modal-close" data-action="close-modal"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        </div>
        <form data-action="create-list">
            <div class="tier-field-group tier-field-group--mb-1">
                <label><?= sanitize(__('media.common.title')) ?></label>
                <input type="text" id="newListTitle" class="tier-field-input" required />
            </div>
            <div class="tier-field-group tier-field-group--mb-1">
                <label><?= sanitize(__('media.common.notes')) ?></label>
                <textarea id="newListDesc" class="tier-field-textarea" rows="3"></textarea>
            </div>
            <div class="tier-field-group tier-field-group--mb-1-5">
                <label><?= sanitize(__('media.common.visibility')) ?></label>
                <select id="newListVisibility" class="tier-field-select">
                    <option value="public"><?= sanitize(__('media.visibility.public')) ?></option>
                    <option value="friends_only"><?= sanitize(__('media.visibility.friends_only')) ?></option>
                    <option value="private"><?= sanitize(__('media.visibility.private')) ?></option>
                </select>
            </div>
            <div class="media-actions-row">
                <button type="button" class="media-btn media-btn--secondary" data-action="close-modal"><?= sanitize(__('media.common.cancel')) ?></button>
                <button type="submit" class="media-btn media-btn--primary"><?= sanitize(__('media.common.save')) ?></button>
            </div>
        </form>
    </div>
</div>
