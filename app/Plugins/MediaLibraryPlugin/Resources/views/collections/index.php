<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()
    ->enqueue('media_library_css')
    ->enqueue('media_library_js');

$myLists = $myLists ?? [];
$isLoggedIn = (bool)($isLoggedIn ?? false);
?>
<div class="media-page">
    <div class="media-header">
        <h1 class="media-header__title">
            <i class="fa-solid fa-list"></i>
            <?= sanitize(__('media.nav.custom_lists')) ?>
        </h1>
        <?php if ($isLoggedIn): ?>
            <div class="media-header__actions">
                <button type="button" class="media-btn media-btn--primary" data-action="open-create-modal">
                    <i class="fa-solid fa-plus"></i>
                    <?= sanitize(__('media.common.create')) ?>
                </button>
            </div>
        <?php endif; ?>
    </div>

    <?php if (empty($myLists)): ?>
        <?= render_status_card(
            'info',
            __('media.common.no_records'),
            __('media.errors.not_found')
        ) ?>
    <?php else: ?>
        <div class="media-grid media-grid--collections">
            <?php foreach ($myLists as $list): ?>
                <div class="media-card">
                    <div class="media-card__content media-card__content--padded">
                        <div class="media-card__header-flex">
                            <h3 class="media-card__title media-card__title--md">
                                <a href="<?= sanitize(route('media.collections.show', ['id' => $list->getId()])) ?>" class="media-card__link">
                                    <?= sanitize($list->getTitle()) ?>
                                </a>
                            </h3>
                            <span class="media-card__badge media-card__badge--static">
                                <?= sanitize($list->getVisibility()->label()) ?>
                            </span>
                        </div>
                        <?php if ($list->getDescription()): ?>
                            <p class="media-card__desc">
                                <?= sanitize($list->getDescription()) ?>
                            </p>
                        <?php endif; ?>
                        <div class="media-card__progress media-card__progress--clean">
                            <span>
                                <i class="fa-solid fa-film"></i> <?= (int)$list->getEntriesCount() ?> <?= sanitize(__('media.common.all')) ?>
                            </span>
                            <a href="<?= sanitize(route('media.collections.show', ['id' => $list->getId()])) ?>" class="media-btn media-btn--secondary media-btn--sm">
                                <?= sanitize(__('media.common.details')) ?> &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="media-modal-backdrop hidden" id="createListModal" hidden data-media-config data-collections-url="<?= sanitize(route('api.v1.collections.index')) ?>">
    <div class="media-modal-content">
        <div class="media-modal-header">
            <h3 class="media-modal-title"><?= sanitize(__('media.common.create')) ?></h3>
            <button type="button" class="media-modal-close" data-action="close-modal"><i class="fa-solid fa-xmark"></i></button>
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
