<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()
    ->enqueue('media_library_css')
    ->enqueue('media_library_js');

$list = $list ?? null;
$items = $items ?? [];
$isOwner = (bool)($isOwner ?? false);
$author = $author ?? null;
$card = $card ?? null;
$isLoggedIn = (bool)($isLoggedIn ?? false);

$referer = (string)($_SERVER['HTTP_REFERER'] ?? '');
$backToMine = str_contains($referer, '/lists/mine');
$backUrl = $backToMine
    ? (function_exists('route') ? route('media.lists.mine') : '/lists/mine')
    : (function_exists('route') ? route('media.lists.index', ['kind' => 'collection']) : '/lists?kind=collection');
$backLabel = $backToMine ? __('media.discovery.back_to_mine') : __('media.discovery.back_to_discovery');

$coverImage = $list?->getCoverImagePath() ?? $card?->getCoverImagePath();
$likeCount = $card !== null ? $card->getLikeCount() : 0;
$isLiked = $card !== null ? $card->isLikedByViewer() : false;
$loginUrl = function_exists('route') ? route('login', ['return_to' => $_SERVER['REQUEST_URI'] ?? '/lists']) : '/login';

$authorUsername = $author !== null ? (string)$author->username : '';
$authorAvatar = $author !== null && !empty($author->avatar) ? (string)$author->avatar : (function_exists('current_user_avatar') ? current_user_avatar() : '/themes/default/assets/images/default-avatar.png');
$authorProfileUrl = function_exists('route') && $authorUsername !== '' ? route('user.profile', ['username' => $authorUsername]) : '#';
?>
<div class="media-page" data-media-config data-collections-url="<?= sanitize(route('api.v1.collections.index')) ?>" data-collections-redirect="<?= sanitize(route('media.lists.mine')) ?>">
    <div class="media-header">
        <div>
            <a href="<?= sanitize($backUrl) ?>" class="media-btn media-btn--secondary media-btn--sm media-btn--mb">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <?= sanitize($backLabel) ?>
            </a>
            <h1 class="media-header__title">
                <?= sanitize($list ? $list->getTitle() : '') ?>
                <span class="media-card__badge media-card__badge--static-sm">
                    <?= sanitize($list ? $list->getVisibility()->label() : '') ?>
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
            <?php if ($list && $list->getDescription()): ?>
                <p class="media-card__desc--wide">
                    <?= sanitize($list->getDescription()) ?>
                </p>
            <?php endif; ?>
        </div>
        <div class="media-header__actions">
            <?php if ($list !== null): ?>
                <button type="button"
                    class="media-like-btn <?= $isLiked ? 'is-liked' : '' ?>"
                    data-action="toggle-list-like"
                    data-kind="collection"
                    data-id="<?= (int)$list->getId() ?>"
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

            <?php if ($isOwner && $list !== null): ?>
                <button type="button" class="media-btn media-btn--primary" data-action="open-search-modal">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i> <?= sanitize(__('media.tier_editor.search_and_add')) ?>
                </button>
                <button type="button" class="media-btn media-btn--danger media-btn--sm" data-action="delete-collection" data-list-id="<?= (int)$list->getId() ?>">
                    <i class="fa-solid fa-trash" aria-hidden="true"></i> <?= sanitize(__('media.common.delete')) ?>
                </button>
            <?php endif; ?>
            <?php if ($list !== null): ?>
                <button type="button" class="media-btn media-btn--secondary media-btn--sm" data-action="duplicate-collection" data-list-id="<?= (int)$list->getId() ?>">
                    <i class="fa-solid fa-copy" aria-hidden="true"></i> <?= sanitize(__('media.common.duplicate')) ?>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($coverImage)): ?>
        <div class="media-show-cover-banner">
            <img src="<?= sanitize($coverImage) ?>" alt="<?= sanitize($list ? $list->getTitle() : '') ?>" class="media-show-cover-img" loading="lazy" />
        </div>
    <?php endif; ?>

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
                        <?php if ($isOwner && $list !== null): ?>
                            <button type="button" class="tier-item__remove" data-action="remove-collection-item" data-list-id="<?= (int)$list->getId() ?>" data-item-id="<?= (int)$item->getMediaItemId() ?>"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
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
