<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()->enqueue('media_library_css');

$items = $items ?? [];
$total = (int)($total ?? 0);
$page = (int)($page ?? 1);
$totalPages = (int)($totalPages ?? 1);
$filters = $filters ?? [];
?>
<div class="media-page">
    <div class="media-header">
        <h1 class="media-header__title">
            <i class="fa-solid fa-layer-group"></i>
            <?= sanitize(__('media.nav.catalog')) ?>
        </h1>
        <div class="media-header__actions">
            <a href="<?= sanitize(route('media.library')) ?>" class="media-btn media-btn--secondary">
                <i class="fa-solid fa-bookmark"></i>
                <?= sanitize(__('media.nav.my_library')) ?>
            </a>
            <a href="<?= sanitize(route('media.tierlists')) ?>" class="media-btn media-btn--secondary">
                <i class="fa-solid fa-list-ol"></i>
                <?= sanitize(__('media.nav.tier_lists')) ?>
            </a>
        </div>
    </div>

    <div class="media-filters-bar">
        <form method="GET" action="<?= sanitize(route('media.catalog')) ?>" class="media-filters-bar__form">
            <input type="text" name="search" value="<?= sanitize((string)($filters['search'] ?? '')) ?>" class="media-filter-input" placeholder="<?= sanitize(__('media.common.search')) ?>..." style="min-width: 200px;" />
            <select name="type" class="media-filter-select">
                <option value=""><?= sanitize(__('media.common.all')) ?> (<?= sanitize(__('media.common.type')) ?>)</option>
                <option value="anime" <?= ($filters['type'] ?? '') === 'anime' ? 'selected' : '' ?>><?= sanitize(__('media.enums.type.anime')) ?></option>
                <option value="manga" <?= ($filters['type'] ?? '') === 'manga' ? 'selected' : '' ?>><?= sanitize(__('media.enums.type.manga')) ?></option>
            </select>
            <select name="order_by" class="media-filter-select">
                <option value="popular"><?= sanitize(__('media.common.all')) ?></option>
                <option value="score" <?= ($filters['order_by'] ?? '') === 'score' ? 'selected' : '' ?>><?= sanitize(__('media.common.score')) ?></option>
                <option value="title" <?= ($filters['order_by'] ?? '') === 'title' ? 'selected' : '' ?>><?= sanitize(__('media.common.title')) ?></option>
                <option value="newest" <?= ($filters['order_by'] ?? '') === 'newest' ? 'selected' : '' ?>><?= sanitize(__('media.common.actions')) ?></option>
            </select>
            <button type="submit" class="media-btn media-btn--primary"><?= sanitize(__('media.common.filter')) ?></button>
            <?php if (!empty($filters['search']) || !empty($filters['type'])): ?>
                <a href="<?= sanitize(route('media.catalog')) ?>" class="media-btn media-btn--secondary"><?= sanitize(__('media.common.clear_filters')) ?></a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($items)): ?>
        <?= render_status_card(
            'info',
            __('media.common.no_records'),
            __('media.errors.not_found'),
            [
                ['label' => __('media.common.clear_filters'), 'url' => route('media.catalog'), 'class' => 'btn-primary'],
            ]
        ) ?>
    <?php else: ?>
        <div class="media-grid">
            <?php foreach ($items as $item): ?>
                <div class="media-card">
                    <div class="media-card__cover-wrap">
                        <img src="<?= sanitize($item->getCoverImage() ?? '/themes/default/assets/images/placeholder-cover.jpg') ?>" alt="<?= sanitize($item->getTitleRomaji()) ?>" class="media-card__cover" loading="lazy" />
                        <span class="media-card__badge"><?= sanitize($item->getType()->label()) ?></span>
                    </div>
                    <div class="media-card__content">
                        <h3 class="media-card__title" title="<?= sanitize($item->getTitleRomaji()) ?>">
                            <?= sanitize($item->getTitleRomaji()) ?>
                        </h3>
                        <div class="media-card__subtitle">
                            <?= sanitize($item->getFormat()->label()) ?> &bull; <?= sanitize($item->getStatus()->label()) ?>
                        </div>
                        <div class="media-card__progress">
                            <span>
                                <?php if ($item->getType()->value === 'anime'): ?>
                                    <?= $item->getEpisodes() !== null ? (int)$item->getEpisodes() . ' ' . sanitize(__('media.common.episodes')) : '?' ?>
                                <?php else: ?>
                                    <?= $item->getChapters() !== null ? (float)$item->getChapters() . ' ' . sanitize(__('media.common.chapters')) : '?' ?>
                                <?php endif; ?>
                            </span>
                            <?php if ($item->getAverageScore() !== null): ?>
                                <span style="color: #ecc94b; font-weight: 700;">
                                    <i class="fa-solid fa-star"></i> <?= number_format($item->getAverageScore(), 1) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <div style="display: flex; justify-content: center; gap: 0.5rem; margin-top: 2rem;">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>&<?= http_build_query(array_diff_key($filters, ['page' => 1])) ?>" class="media-btn media-btn--secondary">&laquo;</a>
                <?php endif; ?>
                <span class="media-btn media-btn--primary"><?= $page ?> / <?= $totalPages ?></span>
                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 ?>&<?= http_build_query(array_diff_key($filters, ['page' => 1])) ?>" class="media-btn media-btn--secondary">&raquo;</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
