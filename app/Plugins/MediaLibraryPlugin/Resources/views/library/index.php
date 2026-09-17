<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()
    ->enqueue('media_library_css')
    ->enqueue('media_library_js');

$entries = $entries ?? [];
$stats = $stats ?? [];
$filters = $filters ?? [];
$currentType = $filters['type'] ?? 'anime';
$currentStatus = $filters['status'] ?? '';
$isOwner = (bool)($isOwner ?? false);
?>
<div class="media-page" data-media-config data-library-url="<?= sanitize(route('api.v1.library.index')) ?>">
    <div class="media-header">
        <h1 class="media-header__title">
            <i class="fa-solid fa-bookmark"></i>
            <?= sanitize(__('media.nav.my_library')) ?>
        </h1>
        <div class="media-header__actions">
            <a href="<?= sanitize(route('media.catalog')) ?>" class="media-btn media-btn--primary">
                <i class="fa-solid fa-plus"></i>
                <?= sanitize(__('media.common.add_to_library')) ?>
            </a>
            <a href="<?= sanitize(route('media.collections')) ?>" class="media-btn media-btn--secondary">
                <i class="fa-solid fa-list"></i>
                <?= sanitize(__('media.nav.custom_lists')) ?>
            </a>
        </div>
    </div>

    <div class="media-nav-tabs">
        <a href="?type=anime" class="media-nav-tab <?= $currentType === 'anime' ? 'media-nav-tab--active' : '' ?>">
            <i class="fa-solid fa-tv"></i> <?= sanitize(__('media.type.anime')) ?>
        </a>
        <a href="?type=manga" class="media-nav-tab <?= $currentType === 'manga' ? 'media-nav-tab--active' : '' ?>">
            <i class="fa-solid fa-book-open"></i> <?= sanitize(__('media.type.manga')) ?>
        </a>
    </div>

    <div class="media-stats-bar">
        <div class="media-stat-card">
            <span class="media-stat-card__label"><?= sanitize(__('media.common.all')) ?></span>
            <span class="media-stat-card__value">
                <?= $currentType === 'anime' ? (int)($stats['anime']['total_entries'] ?? 0) : (int)($stats['manga']['total_entries'] ?? 0) ?>
            </span>
        </div>
        <div class="media-stat-card">
            <span class="media-stat-card__label">
                <?= $currentType === 'anime' ? sanitize(__('media.common.episodes')) : sanitize(__('media.common.chapters')) ?>
            </span>
            <span class="media-stat-card__value">
                <?= $currentType === 'anime' ? (int)($stats['anime']['episodes_watched'] ?? 0) : (float)($stats['manga']['chapters_read'] ?? 0) ?>
            </span>
        </div>
        <div class="media-stat-card">
            <span class="media-stat-card__label"><?= sanitize(__('media.common.score')) ?></span>
            <span class="media-stat-card__value" style="color: #ecc94b;">
                <i class="fa-solid fa-star"></i>
                <?= $currentType === 'anime' ? number_format((float)($stats['anime']['mean_score'] ?? 0), 2) : number_format((float)($stats['manga']['mean_score'] ?? 0), 2) ?>
            </span>
        </div>
    </div>

    <div class="media-filters-bar">
        <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
            <a href="?type=<?= $currentType ?>" class="media-btn <?= empty($currentStatus) ? 'media-btn--primary' : 'media-btn--secondary' ?> media-btn--sm">
                <?= sanitize(__('media.common.all')) ?>
            </a>
            <?php
            $statuses = $currentType === 'anime'
                ? ['watching', 'completed', 'paused', 'dropped', 'plan_to_watch']
                : ['reading', 'completed', 'paused', 'dropped', 'plan_to_read'];
            ?>
            <?php foreach ($statuses as $st): ?>
                <a href="?type=<?= $currentType ?>&status=<?= $st ?>" class="media-btn <?= $currentStatus === $st ? 'media-btn--primary' : 'media-btn--secondary' ?> media-btn--sm">
                    <?= sanitize(\App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaLibraryStatus::tryFrom($st)?->label() ?? $st) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (empty($entries)): ?>
        <?= render_status_card(
            'info',
            __('media.common.no_records'),
            __('media.errors.not_found'),
            [
                ['label' => __('media.nav.catalog'), 'url' => route('media.catalog'), 'class' => 'btn-primary'],
            ]
        ) ?>
    <?php else: ?>
        <div class="media-grid">
            <?php foreach ($entries as $entry): ?>
                <?php $item = $entry->getMediaItem(); ?>
                <div class="media-card" id="entry-card-<?= $entry->getId() ?>">
                    <div class="media-card__cover-wrap">
                        <img src="<?= sanitize($item?->getCoverImage() ?? '/themes/default/assets/images/placeholder-cover.jpg') ?>" alt="<?= sanitize($item?->getTitleRomaji() ?? '') ?>" class="media-card__cover" loading="lazy" />
                        <span class="media-card__badge"><?= sanitize($entry->getStatus()->label()) ?></span>
                    </div>
                    <div class="media-card__content">
                        <h3 class="media-card__title" title="<?= sanitize($item?->getTitleRomaji() ?? '') ?>">
                            <?= sanitize($item?->getTitleRomaji() ?? '') ?>
                        </h3>
                        <div class="media-card__subtitle">
                            <?php if ($entry->getScore() !== null): ?>
                                <span style="color: #ecc94b; font-weight: 700;">
                                    <i class="fa-solid fa-star"></i> <?= number_format($entry->getScore(), 1) ?>
                                </span> &bull;
                            <?php endif; ?>
                            <?= sanitize($item?->getFormat()->label() ?? '') ?>
                        </div>
                        <div class="media-card__progress">
                            <span>
                                <?php if ($currentType === 'anime'): ?>
                                    <?= (int)$entry->getProgressEpisodes() ?> / <?= $item?->getEpisodes() !== null ? (int)$item->getEpisodes() : '?' ?> <?= sanitize(__('media.common.episodes')) ?>
                                <?php else: ?>
                                    <?= (float)$entry->getProgressChapters() ?> / <?= $item?->getChapters() !== null ? (float)$item->getChapters() : '?' ?> <?= sanitize(__('media.common.chapters')) ?>
                                <?php endif; ?>
                            </span>
                            <?php if ($isOwner): ?>
                                <button type="button" class="media-btn media-btn--secondary media-btn--sm" data-action="increment-progress" data-entry-id="<?= $entry->getId() ?>" data-type="<?= sanitize($currentType) ?>">
                                    +1
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>


