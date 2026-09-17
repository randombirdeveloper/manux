<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()
    ->enqueue('tier_editor_css')
    ->enqueue('media_library_css')
    ->enqueue('media_library_js');

$tierList = $tierList ?? null;
$populatedTiers = $populatedTiers ?? ['rows' => [], 'pool' => []];
$isOwner = (bool)($isOwner ?? false);
$author = $author ?? null;
?>
<div class="tier-editor-container" data-media-config data-duplicate-tier-list-url="<?= sanitize(route('api.v1.tierlists.index')) ?>" data-edit-url-pattern="<?= sanitize(route('media.tierlists.edit', ['id' => 999999])) ?>">
    <div class="tier-editor-header">
        <div>
            <a href="<?= sanitize(route('media.tierlists')) ?>" class="media-btn media-btn--secondary media-btn--sm" style="margin-bottom: 0.5rem;">
                <i class="fa-solid fa-arrow-left"></i> <?= sanitize(__('media.nav.tier_lists')) ?>
            </a>
            <h1 style="font-size: 1.75rem; font-weight: 800; color: var(--theme-text); margin: 0;">
                <?= sanitize($tierList ? $tierList->getTitle() : '') ?>
            </h1>
            <?php if ($tierList && $tierList->getDescription()): ?>
                <p style="color: var(--theme-text-muted); margin: 0.5rem 0 0 0;">
                    <?= sanitize($tierList->getDescription()) ?>
                </p>
            <?php endif; ?>
        </div>
        <div style="display: flex; gap: 0.5rem; align-items: center;">
            <?php if ($isOwner): ?>
                <a href="<?= sanitize(route('media.tierlists.edit', ['id' => (int)$tierList->getId()])) ?>" class="media-btn media-btn--primary">
                    <i class="fa-solid fa-pen"></i> <?= sanitize(__('media.common.edit')) ?>
                </a>
            <?php endif; ?>
            <button type="button" class="media-btn media-btn--secondary" onclick="duplicateTierList(<?= $tierList->getId() ?>)">
                <i class="fa-solid fa-copy"></i> <?= sanitize(__('media.common.duplicate')) ?>
            </button>
        </div>
    </div>

    <div class="tier-rows-container">
        <?php foreach ($populatedTiers['rows'] as $row): ?>
            <div class="tier-row">
                <div class="tier-row__header" style="background-color: <?= sanitize($row['color'] ?? '#ff7f7f') ?>;">
                    <span class="tier-row__label"><?= sanitize($row['label'] ?? '') ?></span>
                </div>
                <div class="tier-row__items">
                    <?php foreach ($row['populated_items'] ?? [] as $item): ?>
                        <div class="tier-item">
                            <img src="<?= sanitize($item->getCoverImage() ?? '/themes/default/assets/images/placeholder-cover.jpg') ?>" class="tier-item__cover" loading="lazy" />
                            <div class="tier-item__title"><?= sanitize($item->getTitleRomaji()) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>


