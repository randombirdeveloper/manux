<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()->enqueue('media_library_css');

$targetUser = $targetUser ?? null;
$entries = $entries ?? [];
$stats = $stats ?? [];
$filters = $filters ?? [];
$currentType = $filters['type'] ?? 'anime';
$currentStatus = $filters['status'] ?? '';
$isOwner = (bool)($isOwner ?? false);
$username = $targetUser ? $targetUser->username : '';
?>
<div class="media-page">
    <div class="media-header">
        <h1 class="media-header__title">
            <i class="fa-solid fa-user"></i>
            <?= sanitize($username) ?> &bull; <?= sanitize(__('media.nav.my_library')) ?>
        </h1>
        <div class="media-header__actions">
            <a href="/profile/<?= sanitize($username) ?>" class="media-btn media-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <?= sanitize(__('media.common.actions')) ?>
            </a>
        </div>
    </div>

    <div class="media-nav-tabs">
        <a href="?type=anime" class="media-nav-tab <?= $currentType === 'anime' ? 'media-nav-tab--active' : '' ?>">
            <i class="fa-solid fa-tv"></i> <?= sanitize(__('media.enums.type.anime')) ?>
        </a>
        <a href="?type=manga" class="media-nav-tab <?= $currentType === 'manga' ? 'media-nav-tab--active' : '' ?>">
            <i class="fa-solid fa-book-open"></i> <?= sanitize(__('media.enums.type.manga')) ?>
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

    <?php if (empty($entries)): ?>
        <?= render_status_card(
            'info',
            __('media.common.no_records'),
            __('media.errors.not_found')
        ) ?>
    <?php else: ?>
        <div class="media-grid">
            <?php foreach ($entries as $entry): ?>
                <?php $item = $entry->getMediaItem(); ?>
                <div class="media-card">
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
                                    <?= (int)$entry->getProgressEpisodes() ?> / <?= $item?->getEpisodes() !== null ? (int)$item->getEpisodes() : '?' ?>
                                <?php else: ?>
                                    <?= (float)$entry->getProgressChapters() ?> / <?= $item?->getChapters() !== null ? (float)$item->getChapters() : '?' ?>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
