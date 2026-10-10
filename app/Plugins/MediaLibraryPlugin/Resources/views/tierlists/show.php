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
$card = $card ?? null;
$isLoggedIn = (bool)($isLoggedIn ?? false);

$referer = (string)($_SERVER['HTTP_REFERER'] ?? '');
$backToMine = str_contains($referer, '/lists/mine');
$backUrl = $backToMine
    ? (function_exists('route') ? route('media.lists.mine') : '/lists/mine')
    : (function_exists('route') ? route('media.lists.index', ['kind' => 'tier']) : '/lists?kind=tier');
$backLabel = $backToMine ? __('media.discovery.back_to_mine') : __('media.discovery.back_to_discovery');

$coverImage = $tierList?->getCoverImagePath() ?? $card?->getCoverImagePath();
$likeCount = $card !== null ? $card->getLikeCount() : 0;
$isLiked = $card !== null ? $card->isLikedByViewer() : false;
$loginUrl = function_exists('route') ? route('login', ['return_to' => $_SERVER['REQUEST_URI'] ?? '/lists']) : '/login';

$authorUsername = $author !== null ? (string)$author->username : '';
$authorAvatar = $author !== null && !empty($author->avatar) ? (string)$author->avatar : (function_exists('current_user_avatar') ? current_user_avatar() : '/themes/default/assets/images/default-avatar.png');
$authorProfileUrl = function_exists('route') && $authorUsername !== '' ? route('user.profile', ['username' => $authorUsername]) : '#';
?>
<div class="tier-editor-container" data-media-config data-duplicate-tier-list-url="<?= sanitize(route('api.v1.tierlists.index')) ?>" data-edit-url-pattern="<?= sanitize(route('media.tierlists.edit', ['id' => 999999])) ?>">
    <div class="tier-editor-header">
        <div>
            <a href="<?= sanitize($backUrl) ?>" class="media-btn media-btn--secondary media-btn--sm media-btn--mb">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <?= sanitize($backLabel) ?>
            </a>
            <h1 class="media-title--xl">
                <?= sanitize($tierList ? $tierList->getTitle() : '') ?>
                <span class="media-card__badge media-card__badge--static-sm">
                    <?= sanitize($tierList ? $tierList->getVisibility()->label() : '') ?>
                </span>
            </h1>
            <?php if ($authorUsername !== ''): ?>
                <div class="media-card-author media-card-author--show">
                    <a href="<?= sanitize($authorProfileUrl) ?>" class="media-card-author">
                        <img src="<?= sanitize($authorAvatar) ?>" alt="<?= sanitize($authorUsername) ?>" class="media-card-author-avatar" loading="lazy" width="28" height="28" />
                        <span class="media-card-author-name"><?= sanitize($authorUsername) ?></span>
                    </a>
                </div>
            <?php endif; ?>
            <?php if ($tierList && $tierList->getDescription()): ?>
                <p class="media-card__desc--wide">
                    <?= sanitize($tierList->getDescription()) ?>
                </p>
            <?php endif; ?>
        </div>
        <div class="media-flex-row">
            <?php if ($tierList !== null): ?>
                <button type="button"
                    class="media-like-btn <?= $isLiked ? 'is-liked' : '' ?>"
                    data-action="toggle-list-like"
                    data-kind="tier"
                    data-id="<?= (int)$tierList->getId() ?>"
                    data-is-liked="<?= $isLiked ? '1' : '0' ?>"
                    data-like-count="<?= (int)$likeCount ?>"
                    data-guest="<?= $isLoggedIn ? '0' : '1' ?>"
                    data-login-url="<?= sanitize($loginUrl) ?>"
                    data-swal-login-title="<?= sanitize(__('media.discovery.like')) ?>"
                    data-swal-login-text="<?= sanitize(__('media.discovery.login_to_like')) ?>"
                    data-swal-error-title="<?= sanitize(__('media.discovery.error_title')) ?>"
                    data-swal-error-text="<?= sanitize(__('media.discovery.like_error')) ?>"
                    aria-label="<?= sanitize(__('media.discovery.likes_count', ['count' => (string)$likeCount])) ?>">
                    <i class="<?= $isLiked ? 'fa-solid' : 'fa-regular' ?> fa-heart" aria-hidden="true"></i>
                    <span class="media-like-count"><?= (int)$likeCount ?></span>
                </button>
            <?php endif; ?>

            <?php if ($isOwner && $tierList !== null): ?>
                <a href="<?= sanitize(route('media.tierlists.edit', ['id' => (int)$tierList->getId()])) ?>" class="media-btn media-btn--primary">
                    <i class="fa-solid fa-pen" aria-hidden="true"></i> <?= sanitize(__('media.common.edit')) ?>
                </a>
            <?php endif; ?>
            <?php if ($tierList !== null): ?>
                <button type="button" class="media-btn media-btn--secondary" data-action="duplicate-tier-list" data-tierlist-id="<?= (int)$tierList->getId() ?>">
                    <i class="fa-solid fa-copy" aria-hidden="true"></i> <?= sanitize(__('media.common.duplicate')) ?>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($coverImage)): ?>
        <div class="media-show-cover-banner">
            <img src="<?= sanitize($coverImage) ?>" alt="<?= sanitize($tierList ? $tierList->getTitle() : '') ?>" class="media-show-cover-img" loading="lazy" />
        </div>
    <?php endif; ?>

    <div class="tier-rows-container">
        <?php foreach ($populatedTiers['rows'] as $row): ?>
            <div class="tier-row">
                <div class="tier-row__header" data-tier-color="<?= sanitize($row['color'] ?? '#ff7f7f') ?>">
                    <span class="tier-row__label"><?= sanitize($row['label'] ?? '') ?></span>
                </div>
                <div class="tier-row__items">
                    <?php foreach ($row['populated_items'] ?? [] as $item): ?>
                        <div class="tier-item">
                            <img src="<?= sanitize($item->getCoverImage() ?? '/themes/default/assets/images/placeholder-cover.jpg') ?>" alt="<?= sanitize($item->getTitleRomaji() ?: __('media.tier_editor.item_cover')) ?>" class="tier-item__cover" loading="lazy" />
                            <div class="tier-item__title"><?= sanitize($item->getTitleRomaji()) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
