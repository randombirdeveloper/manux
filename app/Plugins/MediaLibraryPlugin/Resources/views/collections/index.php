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
        <div class="media-grid" style="grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));">
            <?php foreach ($myLists as $list): ?>
                <div class="media-card">
                    <div class="media-card__content" style="padding: 1.25rem;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem;">
                            <h3 class="media-card__title" style="font-size: 1.1rem;">
                                <a href="/collections/<?= $list->getId() ?>" style="color: inherit; text-decoration: none;">
                                    <?= sanitize($list->getTitle()) ?>
                                </a>
                            </h3>
                            <span class="media-card__badge" style="position: static; font-size: 0.7rem;">
                                <?= sanitize($list->getVisibility()->label()) ?>
                            </span>
                        </div>
                        <?php if ($list->getDescription()): ?>
                            <p style="font-size: 0.85rem; color: var(--theme-text-muted); margin: 0 0 1rem 0; line-height: 1.4;">
                                <?= sanitize($list->getDescription()) ?>
                            </p>
                        <?php endif; ?>
                        <div class="media-card__progress" style="border: none; padding: 0;">
                            <span>
                                <i class="fa-solid fa-film"></i> <?= (int)$list->getEntriesCount() ?> <?= sanitize(__('media.common.all')) ?>
                            </span>
                            <a href="/collections/<?= $list->getId() ?>" class="media-btn media-btn--secondary media-btn--sm">
                                <?= sanitize(__('media.common.details')) ?> &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="media-modal-backdrop" id="createListModal" style="display: none;" data-media-config data-collections-url="<?= sanitize(route('api.v1.collections.index')) ?>">
    <div class="media-modal-content">
        <div class="media-modal-header">
            <h3 class="media-modal-title"><?= sanitize(__('media.common.create')) ?></h3>
            <button type="button" class="media-modal-close" data-action="close-modal"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form data-action="create-list">
            <div class="tier-field-group" style="margin-bottom: 1rem;">
                <label><?= sanitize(__('media.common.title')) ?></label>
                <input type="text" id="newListTitle" class="tier-field-input" required />
            </div>
            <div class="tier-field-group" style="margin-bottom: 1rem;">
                <label><?= sanitize(__('media.common.notes')) ?></label>
                <textarea id="newListDesc" class="tier-field-textarea" rows="3"></textarea>
            </div>
            <div class="tier-field-group" style="margin-bottom: 1.5rem;">
                <label><?= sanitize(__('media.common.visibility')) ?></label>
                <select id="newListVisibility" class="tier-field-select">
                    <option value="public"><?= sanitize(__('media.visibility.public')) ?></option>
                    <option value="friends_only"><?= sanitize(__('media.visibility.friends_only')) ?></option>
                    <option value="private"><?= sanitize(__('media.visibility.private')) ?></option>
                </select>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                <button type="button" class="media-btn media-btn--secondary" data-action="close-modal"><?= sanitize(__('media.common.cancel')) ?></button>
                <button type="submit" class="media-btn media-btn--primary"><?= sanitize(__('media.common.save')) ?></button>
            </div>
        </form>
    </div>
</div>


