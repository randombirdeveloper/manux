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
        <h2 style="font-size: 1.25rem; font-weight: 700; color: var(--theme-text); margin: 1.5rem 0 1rem 0;">
            <?= sanitize(__('media.nav.my_library')) ?>
        </h2>
        <div class="media-grid" style="grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); margin-bottom: 2.5rem;">
            <?php foreach ($myTierLists as $tl): ?>
                <div class="media-card">
                    <div class="media-card__content" style="padding: 1.25rem;">
                        <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem;">
                            <h3 class="media-card__title" style="font-size: 1.1rem;">
                                <a href="/tier-lists/<?= $tl->getId() ?>" style="color: inherit; text-decoration: none;">
                                    <?= sanitize($tl->getTitle()) ?>
                                </a>
                            </h3>
                            <span class="media-card__badge" style="position: static; font-size: 0.7rem;">
                                <?= sanitize($tl->getVisibility()->label()) ?>
                            </span>
                        </div>
                        <?php if ($tl->getDescription()): ?>
                            <p style="font-size: 0.85rem; color: var(--theme-text-muted); margin: 0 0 1rem 0; line-height: 1.4;">
                                <?= sanitize($tl->getDescription()) ?>
                            </p>
                        <?php endif; ?>
                        <div class="media-card__progress" style="border: none; padding: 0;">
                            <a href="/tier-lists/<?= $tl->getId() ?>/edit" class="media-btn media-btn--secondary media-btn--sm">
                                <i class="fa-solid fa-pen"></i> <?= sanitize(__('media.common.edit')) ?>
                            </a>
                            <a href="/tier-lists/<?= $tl->getId() ?>" class="media-btn media-btn--primary media-btn--sm">
                                <?= sanitize(__('media.common.details')) ?> &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h2 style="font-size: 1.25rem; font-weight: 700; color: var(--theme-text); margin: 1.5rem 0 1rem 0;">
        <?= sanitize(__('media.enums.visibility.public')) ?>
    </h2>
    <?php if (empty($publicTierLists)): ?>
        <?= render_status_card(
            'info',
            __('media.common.no_records'),
            __('media.errors.not_found')
        ) ?>
    <?php else: ?>
        <div class="media-grid" style="grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));">
            <?php foreach ($publicTierLists as $tl): ?>
                <div class="media-card">
                    <div class="media-card__content" style="padding: 1.25rem;">
                        <h3 class="media-card__title" style="font-size: 1.1rem; margin-bottom: 0.5rem;">
                            <a href="/tier-lists/<?= $tl->getId() ?>" style="color: inherit; text-decoration: none;">
                                <?= sanitize($tl->getTitle()) ?>
                            </a>
                        </h3>
                        <?php if ($tl->getDescription()): ?>
                            <p style="font-size: 0.85rem; color: var(--theme-text-muted); margin: 0 0 1rem 0; line-height: 1.4;">
                                <?= sanitize($tl->getDescription()) ?>
                            </p>
                        <?php endif; ?>
                        <div class="media-card__progress" style="border: none; padding: 0;">
                            <a href="/tier-lists/<?= $tl->getId() ?>" class="media-btn media-btn--secondary media-btn--sm">
                                <?= sanitize(__('media.common.details')) ?> &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
