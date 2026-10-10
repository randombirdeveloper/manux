<?php

declare(strict_types=1);

$card = $card ?? null;
if ($card === null) {
    return;
}

$isLoggedIn = (bool)($isLoggedIn ?? false);
$owner = $card->getOwner();
$ownerUsername = (string)($owner['username'] ?? '');
$ownerAvatarUrl = (string)($owner['avatar_url'] ?? (function_exists('current_user_avatar') ? current_user_avatar() : '/themes/default/assets/images/default-avatar.png'));
$ownerProfileUrl = (string)($owner['profile_url'] ?? (function_exists('route') && !empty($owner['id']) ? route('user.profile', ['username' => $ownerUsername]) : '#'));

$isLiked = $card->isLikedByViewer();
$likeCount = $card->getLikeCount();
$kind = $card->getKind();
$isTier = $kind === \App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaListKind::TIER;
$coverImage = $card->getCoverImagePath();
$loginUrl = function_exists('route') ? route('login', ['return_to' => $_SERVER['REQUEST_URI'] ?? '/lists']) : '/login';
?>
<div class="media-discovery-card" data-list-kind="<?= sanitize($kind->value) ?>" data-list-id="<?= (int)$card->getId() ?>">
    <div class="media-card-cover-wrap">
        <?php if (!empty($coverImage)): ?>
            <img src="<?= sanitize($coverImage) ?>" alt="<?= sanitize($card->getTitle()) ?>" class="media-card-cover-img" data-cover-img loading="lazy" decoding="async" width="300" height="169" />
        <?php else: ?>
            <div class="media-card-cover-placeholder" aria-hidden="true">
                <i class="fa-solid <?= $isTier ? 'fa-layer-group' : 'fa-list-check' ?>"></i>
            </div>
        <?php endif; ?>
        <div class="media-card-badge-container">
            <span class="media-card-badge <?= $isTier ? 'media-card-badge--tier' : 'media-card-badge--collection' ?>">
                <i class="fa-solid <?= $isTier ? 'fa-layer-group' : 'fa-list-check' ?>"></i>
                <?= sanitize(__($kind->labelKey())) ?>
            </span>
            <?php if ($card->getVisibility() === \App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility::FRIENDS_ONLY): ?>
                <span class="media-card-badge media-card-badge--friends">
                    <i class="fa-solid fa-user-group"></i>
                    <?= sanitize(__('media.discovery.badge_friends')) ?>
                </span>
            <?php elseif ($card->getVisibility() === \App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility::PRIVATE): ?>
                <span class="media-card-badge media-card-badge--private">
                    <i class="fa-solid fa-lock"></i>
                    <?= sanitize(__('media.discovery.badge_private')) ?>
                </span>
            <?php endif; ?>
        </div>
    </div>
    <div class="media-card-body">
        <a href="<?= sanitize($card->getDetailUrl()) ?>" class="media-card-title-link">
            <h3 class="media-card-title"><?= sanitize($card->getTitle()) ?></h3>
        </a>
        <?php if (!empty($card->getDescription())): ?>
            <p class="media-card-desc"><?= sanitize($card->getDescription()) ?></p>
        <?php endif; ?>
        <div class="media-card-profile-tag">
            <i class="fa-solid fa-photo-film"></i>
            <span><?= sanitize(__($card->getMediaProfile()->labelKey())) ?></span>
            <span>&bull;</span>
            <span><?= sanitize(__('media.discovery.items_count', ['count' => (string)$card->getEntriesCount()])) ?></span>
        </div>
    </div>
    <div class="media-card-footer">
        <a href="<?= sanitize($ownerProfileUrl) ?>" class="media-card-author">
            <img src="<?= sanitize($ownerAvatarUrl) ?>" alt="<?= sanitize($ownerUsername) ?>" class="media-card-author-avatar" loading="lazy" width="28" height="28" />
            <span class="media-card-author-name"><?= sanitize($ownerUsername) ?></span>
        </a>
        <button type="button"
            class="media-like-btn <?= $isLiked ? 'is-liked' : '' ?>"
            data-action="toggle-list-like"
            data-kind="<?= sanitize($kind->value) ?>"
            data-id="<?= (int)$card->getId() ?>"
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
    </div>
</div>
