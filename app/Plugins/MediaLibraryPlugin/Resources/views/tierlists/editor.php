<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()
    ->enqueue('tier_editor_css')
    ->enqueue('media_library_css')
    ->enqueue('sortablejs')
    ->enqueue('tier_editor_js');

$tierList = $tierList ?? null;
$template = $template ?? null;
$populatedTiers = $populatedTiers ?? ['rows' => [], 'pool' => []];
$title = $tierList ? $tierList->getTitle() : ($template ? $template->getTitle() : __('media.tier_editor.untitled'));
$desc = $tierList ? $tierList->getDescription() : ($template ? $template->getDescription() : '');
$visibility = $tierList ? $tierList->getVisibility()->value : 'public';
$coverEntryId = $tierList ? $tierList->getCoverEntryId() : null;
$coverImagePath = $tierList ? $tierList->getCoverImagePath() : null;
?>
<div class="tier-editor-container" data-tier-editor data-tier-list-id="<?= $tierList ? $tierList->getId() : '' ?>" data-import-url="<?= sanitize(route('api.v1.media.import')) ?>" data-save-url="<?= sanitize(route('api.v1.tierlists.index')) ?>" data-edit-url-pattern="<?= sanitize(route('media.tierlists.edit', ['id' => 999999])) ?>" data-saved-text="<?= sanitize(__('media.tier_editor.save_status_saved')) ?>" data-save-error-text="<?= sanitize(__('media.tier_editor.save_status_error')) ?>">
    <div class="tier-editor-header">
        <div class="tier-editor-header__info">
            <input type="text" data-tier-title data-meta-input class="tier-editor-title-input" value="<?= sanitize($title) ?>" placeholder="<?= sanitize(__('media.common.title')) ?>" />
            <input type="text" data-tier-description data-meta-input class="tier-field-input tier-field-input--description" value="<?= sanitize((string)$desc) ?>" placeholder="<?= sanitize(__('media.common.notes')) ?>" />
        </div>
        <div class="tier-editor-header__actions">
            <span data-save-status class="tier-save-status tier-save-status--saved">
                <?= sanitize(__('media.tier_editor.save_status_saved')) ?>
            </span>
            <button type="button" class="media-btn media-btn--primary" data-action="open-search-modal">
                <i class="fa-solid fa-plus"></i> <?= sanitize(__('media.tier_editor.search_and_add')) ?>
            </button>
            <button type="button" class="media-btn media-btn--secondary" data-action="add-row">
                <i class="fa-solid fa-layer-group"></i> <?= sanitize(__('media.tier_editor.add_row')) ?>
            </button>
            <?php if ($tierList): ?>
                <a href="<?= sanitize(route('media.tierlists.show', ['id' => (int)$tierList->getId()])) ?>" class="media-btn media-btn--secondary">
                    <i class="fa-solid fa-eye"></i> <?= sanitize(__('media.common.details')) ?>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <div class="tier-meta-section">
        <div class="tier-field-group">
            <label><?= sanitize(__('media.common.visibility')) ?></label>
            <select data-tier-visibility data-meta-input class="tier-field-select">
                <option value="public" <?= $visibility === 'public' ? 'selected' : '' ?>><?= sanitize(__('media.visibility.public')) ?></option>
                <option value="friends_only" <?= $visibility === 'friends_only' ? 'selected' : '' ?>><?= sanitize(__('media.visibility.friends_only')) ?></option>
                <option value="private" <?= $visibility === 'private' ? 'selected' : '' ?>><?= sanitize(__('media.visibility.private')) ?></option>
            </select>
        </div>
        <div class="tier-field-group">
            <label><?= sanitize(__('media.tier_editor.select_cover_entry')) ?></label>
            <select data-tier-cover-entry data-meta-input class="tier-field-select">
                <option value=""><?= sanitize(__('media.common.none')) ?></option>
                <?php
                $allMediaItems = [];
foreach ($populatedTiers['rows'] as $row) {
    foreach ($row['populated_items'] ?? [] as $item) {
        $allMediaItems[$item->getId()] = $item->getTitleRomaji();
    }
}
foreach ($populatedTiers['pool'] as $item) {
    $allMediaItems[$item->getId()] = $item->getTitleRomaji();
}
?>
                <?php foreach ($allMediaItems as $itemId => $itemTitle): ?>
                    <option value="<?= $itemId ?>" <?= $coverEntryId === $itemId ? 'selected' : '' ?>><?= sanitize($itemTitle) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="tier-field-group">
            <label><?= sanitize(__('media.tier_editor.upload_cover')) ?></label>
            <input type="text" data-tier-cover-url data-meta-input class="tier-field-input" value="<?= sanitize((string)$coverImagePath) ?>" placeholder="https://..." />
        </div>
    </div>

    <div class="tier-rows-container" data-tier-rows>
        <?php foreach ($populatedTiers['rows'] as $row): ?>
            <div class="tier-row" data-row-id="<?= sanitize((string)($row['id'] ?? '')) ?>">
                <div class="tier-row__header" data-tier-color="<?= sanitize((string)($row['color'] ?? '#ff7f7f')) ?>">
                    <input type="text" class="tier-row__label" value="<?= sanitize(str_starts_with((string)($row['label'] ?? ''), 'media.tier.') ? __((string)$row['label']) : (string)($row['label'] ?? '')) ?>" />
                </div>
                <div class="tier-row__items" data-tier-items>
                    <?php foreach ($row['populated_items'] ?? [] as $item): ?>
                        <div class="tier-item" data-item-id="<?= $item->getId() ?>">
                            <img src="<?= sanitize($item->getCoverImage() ?? '/themes/default/assets/images/placeholder-cover.jpg') ?>" alt="<?= sanitize($item->getTitleRomaji() ?: __('media.tier_editor.item_cover')) ?>" class="tier-item__cover" loading="lazy" />
                            <div class="tier-item__title"><?= sanitize($item->getTitleRomaji()) ?></div>
                            <button type="button" class="tier-item__remove" data-action="remove-item"><i class="fa-solid fa-xmark"></i></button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="tier-row__actions">
                    <input type="color" data-row-color value="<?= sanitize((string)($row['color'] ?? '#ff7f7f')) ?>" class="tier-row__color-input" />
                    <button type="button" class="tier-row-btn" data-action="move-up"><i class="fa-solid fa-arrow-up"></i></button>
                    <button type="button" class="tier-row-btn" data-action="move-down"><i class="fa-solid fa-arrow-down"></i></button>
                    <button type="button" class="tier-row-btn" data-action="delete-row"><i class="fa-solid fa-trash"></i></button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="tier-pool">
        <div class="tier-pool__header">
            <h3 class="tier-pool__title"><?= sanitize(__('media.tier_editor.unranked_pool')) ?></h3>
        </div>
        <div class="tier-pool__items" data-tier-pool>
            <?php foreach ($populatedTiers['pool'] as $item): ?>
                <div class="tier-item" data-item-id="<?= $item->getId() ?>">
                    <img src="<?= sanitize($item->getCoverImage() ?? '/themes/default/assets/images/placeholder-cover.jpg') ?>" alt="<?= sanitize($item->getTitleRomaji() ?: __('media.tier_editor.item_cover')) ?>" class="tier-item__cover" loading="lazy" />
                    <div class="tier-item__title"><?= sanitize($item->getTitleRomaji()) ?></div>
                    <button type="button" class="tier-item__remove" data-action="remove-item"><i class="fa-solid fa-xmark"></i></button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php \App\Core\FileLoader::include(\App\Core\Path::app('Plugins/MediaLibraryPlugin/Resources/views/search/modal.php')); ?>
