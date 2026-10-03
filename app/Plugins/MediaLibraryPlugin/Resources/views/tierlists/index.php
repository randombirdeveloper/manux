<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()->enqueue('media_library_css');

$publicTierLists = $publicTierLists ?? [];
$myTierLists = $myTierLists ?? [];
$isLoggedIn = (bool)($isLoggedIn ?? false);
?>
<div class="media-page">
    <div class="media-header">
        <h1 class="media-header__title">
            <i class="fa-solid fa-list-ol"></i>
            <?= sanitize(__('media.nav.tier_lists')) ?>
        </h1>
        <div class="media-header__actions">
            <?php if ($isLoggedIn): ?>
                <a href="<?= sanitize(route('media.tierlists.new')) ?>" class="media-btn media-btn--primary">
                    <i class="fa-solid fa-plus"></i>
                    <?= sanitize(__('media.common.create')) ?>
                </a>
            <?php endif; ?>
            <a href="<?= sanitize(route('media.templates')) ?>" class="media-btn media-btn--secondary">
                <i class="fa-solid fa-shapes"></i>
                <?= sanitize(__('media.nav.templates')) ?>
            </a>
        </div>
    </div>

    <?php if ($isLoggedIn && !empty($myTierLists)): ?>
        <h2 class="media-title--lg">
            <?= sanitize(__('media.nav.my_library')) ?>
        </h2>
        <div class="media-grid media-grid--tierlists media-grid--mb">
            <?php foreach ($myTierLists as $tl): ?>
                <div class="media-card">
                    <div class="media-card__content media-card__content--padded">
                        <div class="media-card__header-flex">
                            <h3 class="media-card__title media-card__title--md">
                                <a href="<?= sanitize(route('media.tierlists.show', ['id' => $tl->getId()])) ?>" class="media-card__link">
                                    <?= sanitize($tl->getTitle()) ?>
                                </a>
                            </h3>
                            <span class="media-card__badge media-card__badge--static">
                                <?= sanitize($tl->getVisibility()->label()) ?>
                            </span>
                        </div>
                        <?php if ($tl->getDescription()): ?>
                            <p class="media-card__desc">
                                <?= sanitize($tl->getDescription()) ?>
                            </p>
                        <?php endif; ?>
                        <div class="media-card__progress media-card__progress--clean">
                            <a href="<?= sanitize(route('media.tierlists.edit', ['id' => $tl->getId()])) ?>" class="media-btn media-btn--secondary media-btn--sm">
                                <i class="fa-solid fa-pen"></i> <?= sanitize(__('media.common.edit')) ?>
                            </a>
                            <a href="<?= sanitize(route('media.tierlists.show', ['id' => $tl->getId()])) ?>" class="media-btn media-btn--primary media-btn--sm">
                                <?= sanitize(__('media.common.details')) ?> &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h2 class="media-title--lg">
        <?= sanitize(__('media.enums.visibility.public')) ?>
    </h2>
    <?php if (empty($publicTierLists)): ?>
        <?= render_status_card(
            'info',
            __('media.common.no_records'),
            __('media.errors.not_found')
        ) ?>
    <?php else: ?>
        <div class="media-grid media-grid--tierlists">
            <?php foreach ($publicTierLists as $tl): ?>
                <div class="media-card">
                    <div class="media-card__content media-card__content--padded">
                        <h3 class="media-card__title media-card__title--md media-card__title--mb">
                            <a href="<?= sanitize(route('media.tierlists.show', ['id' => $tl->getId()])) ?>" class="media-card__link">
                                <?= sanitize($tl->getTitle()) ?>
                            </a>
                        </h3>
                        <?php if ($tl->getDescription()): ?>
                            <p class="media-card__desc">
                                <?= sanitize($tl->getDescription()) ?>
                            </p>
                        <?php endif; ?>
                        <div class="media-card__progress media-card__progress--clean">
                            <a href="<?= sanitize(route('media.tierlists.show', ['id' => $tl->getId()])) ?>" class="media-btn media-btn--secondary media-btn--sm">
                                <?= sanitize(__('media.common.details')) ?> &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
