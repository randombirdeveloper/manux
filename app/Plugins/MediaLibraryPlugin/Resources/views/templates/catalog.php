<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()->enqueue('media_library_css');

$templates = $templates ?? [];
?>
<div class="media-page">
    <div class="media-header">
        <h1 class="media-header__title">
            <i class="fa-solid fa-shapes"></i>
            <?= sanitize(__('media.nav.templates')) ?>
        </h1>
        <div class="media-header__actions">
            <a href="<?= sanitize(route('media.templates.new')) ?>" class="media-btn media-btn--primary">
                <i class="fa-solid fa-plus"></i>
                <?= sanitize(__('media.common.create')) ?>
            </a>
            <a href="<?= sanitize(route('media.tierlists')) ?>" class="media-btn media-btn--secondary">
                <i class="fa-solid fa-list-ol"></i>
                <?= sanitize(__('media.nav.tier_lists')) ?>
            </a>
        </div>
    </div>

    <?php if (empty($templates)): ?>
        <?= render_status_card(
            'info',
            __('media.common.no_records'),
            __('media.errors.not_found')
        ) ?>
    <?php else: ?>
        <div class="media-grid" style="grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));">
            <?php foreach ($templates as $t): ?>
                <div class="media-card">
                    <div class="media-card__content" style="padding: 1.25rem;">
                        <h3 class="media-card__title" style="font-size: 1.1rem; margin-bottom: 0.5rem;">
                            <?= sanitize($t->getTitle()) ?>
                        </h3>
                        <?php if ($t->getDescription()): ?>
                            <p style="font-size: 0.85rem; color: var(--theme-text-muted); margin: 0 0 1rem 0; line-height: 1.4;">
                                <?= sanitize($t->getDescription()) ?>
                            </p>
                        <?php endif; ?>
                        <div class="media-card__progress" style="border: none; padding: 0;">
                            <span>
                                <i class="fa-solid fa-fire"></i> <?= (int)$t->getUsageCount() ?>
                            </span>
                            <a href="/tier-lists/new?template_id=<?= $t->getId() ?>" class="media-btn media-btn--primary media-btn--sm">
                                <?= sanitize(__('media.common.create')) ?> &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
