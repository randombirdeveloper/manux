<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()
    ->enqueue('media_library_css')
    ->enqueue('media_library_js');

$list = $list ?? null;
$items = $items ?? [];
$isOwner = (bool)($isOwner ?? false);
?>
<div class="media-page" data-media-config data-collections-url="<?= sanitize(route('api.v1.collections.index')) ?>" data-collections-redirect="<?= sanitize(route('media.collections')) ?>">
    <div class="media-header">
        <div>
            <a href="<?= sanitize(route('media.collections')) ?>" class="media-btn media-btn--secondary media-btn--sm" style="margin-bottom: 0.5rem;">
                <i class="fa-solid fa-arrow-left"></i> <?= sanitize(__('media.nav.custom_lists')) ?>
            </a>
            <h1 class="media-header__title">
                <?= sanitize($list ? $list->getTitle() : '') ?>
                <span class="media-card__badge" style="position: static; font-size: 0.75rem;">
                    <?= sanitize($list ? $list->getVisibility()->label() : '') ?>
                </span>
            </h1>
            <?php if ($list && $list->getDescription()): ?>
                <p style="color: var(--theme-text-muted); margin: 0.5rem 0 0 0; max-width: 700px;">
                    <?= sanitize($list->getDescription()) ?>
                </p>
            <?php endif; ?>
        </div>
        <div class="media-header__actions">
            <?php if ($isOwner): ?>
                <button type="button" class="media-btn media-btn--primary" data-action="open-search-modal">
                    <i class="fa-solid fa-plus"></i> <?= sanitize(__('media.tier_editor.search_and_add')) ?>
                </button>
                <button type="button" class="media-btn media-btn--danger media-btn--sm" data-action="delete-collection" data-list-id="<?= $list->getId() ?>">
                    <i class="fa-solid fa-trash"></i> <?= sanitize(__('media.common.delete')) ?>
                </button>
            <?php endif; ?>
            <button type="button" class="media-btn media-btn--secondary media-btn--sm" data-action="duplicate-collection" data-list-id="<?= $list->getId() ?>">
                <i class="fa-solid fa-copy"></i> <?= sanitize(__('media.common.duplicate')) ?>
            </button>
        </div>
    </div>

    <?php if (empty($items)): ?>
        <?= render_status_card(
            'info',
            __('media.common.no_records'),
            __('media.errors.not_found')
        ) ?>
    <?php else: ?>
        <div class="media-grid">
            <?php foreach ($items as $item): ?>
                <?php $media = $item->getMediaItem(); ?>
                <div class="media-card">
                    <div class="media-card__cover-wrap">
                        <img src="<?= sanitize($media?->getCoverImage() ?? '/themes/default/assets/images/placeholder-cover.jpg') ?>" alt="<?= sanitize($media?->getTitleRomaji() ?? '') ?>" class="media-card__cover" loading="lazy" />
                        <?php if ($isOwner): ?>
                            <button type="button" class="tier-item__remove" data-action="remove-collection-item" data-list-id="<?= $list->getId() ?>" data-item-id="<?= $item->getMediaItemId() ?>"><i class="fa-solid fa-xmark"></i></button>
                        <?php endif; ?>
                    </div>
                    <div class="media-card__content">
                        <h3 class="media-card__title">
                            <?= sanitize($media?->getTitleRomaji() ?? '') ?>
                        </h3>
                        <div class="media-card__subtitle">
                            <?= sanitize($media?->getFormat()->label() ?? '') ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php \App\Core\FileLoader::include(\App\Core\Path::app('Plugins/MediaLibraryPlugin/Resources/views/search/modal.php')); ?>


