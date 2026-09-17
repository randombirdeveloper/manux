<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()
    ->enqueue('media_library_css')
    ->enqueue('media_library_js');

$template = $template ?? null;
?>
<div class="media-page" data-media-config data-templates-url="<?= sanitize(route('api.v1.templates.index')) ?>" data-templates-redirect="<?= sanitize(route('media.templates')) ?>">
    <div class="media-header">
        <h1 class="media-header__title">
            <i class="fa-solid fa-shapes"></i>
            <?= sanitize(__('media.nav.templates')) ?>
        </h1>
        <div class="media-header__actions">
            <a href="<?= sanitize(route('media.templates')) ?>" class="media-btn media-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i> <?= sanitize(__('media.common.cancel')) ?>
            </a>
        </div>
    </div>

    <div class="media-card media-card--form">
        <form data-action="submit-template" data-template-id="<?= $template ? $template->getId() : '' ?>">
            <div class="tier-field-group tier-field-group--spaced">
                <label><?= sanitize(__('media.common.title')) ?></label>
                <input type="text" id="tplTitle" class="tier-field-input" value="<?= sanitize($template ? $template->getTitle() : '') ?>" required />
            </div>
            <div class="tier-field-group tier-field-group--spaced">
                <label><?= sanitize(__('media.common.notes')) ?></label>
                <textarea id="tplDesc" class="tier-field-textarea" rows="3"><?= sanitize($template ? (string)$template->getDescription() : '') ?></textarea>
            </div>
            <div class="tier-field-group tier-field-group--spaced-lg">
                <label><?= sanitize(__('media.common.type')) ?></label>
                <select id="tplCategory" class="tier-field-select">
                    <option value="anime" <?= ($template?->getCategory() ?? 'anime') === 'anime' ? 'selected' : '' ?>><?= sanitize(__('media.enums.type.anime')) ?></option>
                    <option value="manga" <?= ($template?->getCategory() ?? '') === 'manga' ? 'selected' : '' ?>><?= sanitize(__('media.enums.type.manga')) ?></option>
                </select>
            </div>
            <div class="media-form-actions">
                <button type="submit" class="media-btn media-btn--primary">
                    <?= sanitize(__('media.common.save')) ?>
                </button>
            </div>
        </form>
    </div>
</div>

