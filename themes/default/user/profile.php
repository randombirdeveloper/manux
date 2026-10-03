<?php

declare(strict_types=1);

use App\Domain\Entities\Role;
use App\Domain\Entities\UserPrivacySetting;

\App\View\Theme\StyleLoader::getInstance()->enqueueProfile();
\App\View\Theme\StyleLoader::getInstance()->enqueue('profile_social_js');
\App\View\Theme\StyleLoader::getInstance()->enqueue('profile_js');

$user = $user ?? null;
$currentUserId = (int)(current_user_id() ?? 0);
$userId = (int)($user->id ?? 0);
$isSelf = $currentUserId > 0 && $currentUserId === $userId;

$uName = (string)($user->username ?? ($_SESSION['username'] ?? __('components.forum.author')));
$uEmail = (string)($user->email ?? '');
$uRoleId = (int)($user->role_id ?? 5);
$uRole = (string)($user->role ?? ($user->role_name ?? __('components.navbar.members')));
$uRep = (int)($user->reputation ?? ($_SESSION['reputation'] ?? 0));
$uAvatar = (string)($user->avatar ?? '');
$uJoined = (string)($user->created_at ?? '');
$uCustomTitle = (string)($user->custom_title ?? '');
$uSignature = (string)($user->signature ?? '');
$uPostCount = (int)($user->post_count ?? 0);
$initials = mb_strtoupper(mb_substr($uName !== '' ? $uName : 'M', 0, 2, 'UTF-8'), 'UTF-8');

$badgeClass = 'badge--primary';
if ($uRoleId === Role::ROLE_SUPER_ADMIN || $uRoleId === Role::ROLE_ADMIN || $uRole === 'admin') {
    $badgeClass = 'badge--danger';
} elseif ($uRoleId === Role::ROLE_MODERATOR || $uRole === 'moderator') {
    $badgeClass = 'badge--warning';
}

$userThreads = is_array($threads ?? null) ? $threads : [];
$userPosts = is_array($posts ?? null) ? $posts : [];
$userFollowers = is_array($followers ?? null) ? $followers : [];
$userFriends = is_array($friends ?? null) ? $friends : [];
$userVisitors = is_array($visitors ?? null) ? $visitors : [];
$followerCount = (int)($followerCount ?? 0);
$followingCount = (int)($followingCount ?? 0);
$friendCount = (int)($friendCount ?? 0);
$visitorCount = (int)($visitorCount ?? 0);
$canViewFriends = (bool)($canViewFriends ?? true);
$canViewBirthday = (bool)($canViewBirthday ?? true);
$canSendDm = (bool)($canSendDm ?? true);
$isFriend = (bool)($isFriend ?? false);
$isFollowing = (bool)($isFollowing ?? false);
$showVisitorsTab = (bool)($showVisitorsTab ?? true);
$birthdayFormatted = (string)($birthdayFormatted ?? '');
$pendingRequests = is_array($pendingRequests ?? null) ? $pendingRequests : [];
$outgoingRequest = $outgoingRequest ?? null;
$incomingRequest = $incomingRequest ?? null;
$privacy = $privacy ?? new UserPrivacySetting();
$coverPresets = is_array($coverPresets ?? null) ? $coverPresets : \App\Services\ProfileGradientPresets::all();
$bannerPresets = is_array($bannerPresets ?? null) ? $bannerPresets : \App\Domain\Enums\BannerSplashPreset::allPresets();
$canUploadCover = (bool)($canUploadCover ?? (($user !== null && $user->role_id !== null) ? app(\App\Auth\RbacEngine::class)->roleHasPermission((int)$user->role_id, 'profile.upload_cover') : false));
$coverType = (string)($coverType ?? ($user->cover_type ?? 'gradient'));
$coverGradient = (string)($coverGradient ?? ($user->cover_gradient ?? 'sunset_blaze'));
$coverImage = (string)($coverImage ?? ($user->cover_image ?? ''));
$coverUrl = (string)($coverUrl ?? (\App\Core\UploadPathConfig::getCoverUrl($user->cover_image ?? null) ?? ''));
$avatarUrl = (string)($avatarUrl ?? (\App\Core\UploadPathConfig::getAvatarUrl($user->avatar ?? null) ?? ''));
if ($avatarUrl !== '') {
    $uAvatar = $avatarUrl;
}
$userAvatarRaw = (string)($user->avatar ?? '');
$canUploadAvatar = (bool)($canUploadAvatar ?? (($user !== null && $user->role_id !== null) ? app(\App\Auth\RbacEngine::class)->roleHasPermission((int)$user->role_id, 'profile.upload_avatar') : false));
$allAvatars = \App\Domain\Enums\AvatarPreset::allPresets();
$activePresetAvatarName = '';
if (str_starts_with($userAvatarRaw, 'preset:')) {
    $activeSlug = substr($userAvatarRaw, 7);
    $activePresetAvatarName = (string)($allAvatars[$activeSlug]['name'] ?? '');
}
$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();

$canModerate = (bool)($canModerate ?? false);
$canWarn = (bool)($canWarn ?? false);
$canBan = (bool)($canBan ?? false);
$canChangeRole = (bool)($canChangeRole ?? false);
$targetActiveBan = $targetActiveBan ?? null;
$targetWarningPoints = (int)($targetWarningPoints ?? 0);
$hasActiveBan = $targetActiveBan !== null && (is_object($targetActiveBan) ? $targetActiveBan->isActive() : false);

if ($canModerate && !$isSelf) {
    \App\View\Theme\StyleLoader::getInstance()->enqueue('profile_moderation_js');
}
?>
<div class="site-container py-6">
    <div class="profile-hero">
        <div class="profile-cover" id="profile-cover-banner" data-gradient="<?= sanitize($coverGradient) ?>" data-cover-type="<?= sanitize($coverType) ?>">
            <div class="profile-cover__img-wrap image-loader-wrap <?= ($coverUrl !== '' && $coverType === 'image') ? 'is-loading' : 'is-loaded' ?>" id="profile-cover-img-wrap">
                <img src="<?= sanitize($coverUrl) ?>" alt="<?= sanitize($uName) ?>" class="profile-cover__img" id="profile-cover-img" loading="lazy" />
                <div class="image-loader-retry hidden" id="profile-cover-retry" role="status">
                    <button type="button" class="btn btn--sm btn--glass" title="<?= sanitize(__('theme.profile.retry_image')) ?>" aria-label="<?= sanitize(__('theme.profile.retry_image')) ?>">
                        <i class="fa-solid fa-rotate-right mr-1"></i>
                        <span><?= sanitize(__('theme.profile.retry_image')) ?></span>
                    </button>
                </div>
            </div>
            <div class="profile-cover__overlay"></div>
            <?php if ($isSelf): ?>
                <div class="profile-cover__edit-btn-wrap">
                    <button type="button" class="btn btn--outline btn--sm btn--glass" id="btn-toggle-cover-picker" aria-expanded="false" aria-controls="profile-cover-picker-panel">
                        <i class="fa-solid fa-wand-magic-sparkles mr-1.5"></i>
                        <span><?= sanitize(__('theme.profile.change_cover')) ?></span>
                    </button>
                </div>
            <?php endif; ?>
        </div>
        <div class="profile-header">
            <div class="profile-header__main">
                <div class="profile-avatar-wrap image-loader-wrap <?= $uAvatar === '' ? 'is-loaded' : 'is-loading' ?>" id="profile-avatar-wrap">
                    <div class="avatar-fallback <?= $uAvatar !== '' ? 'hidden' : '' ?>" id="profile-avatar-fallback"><?= sanitize($initials) ?></div>
                    <img src="<?= sanitize($uAvatar) ?>" alt="<?= sanitize($uName) ?>" class="profile-avatar <?= $uAvatar === '' ? 'hidden' : '' ?>" id="profile-avatar-img" loading="lazy" />
                    <div class="image-loader-retry hidden" id="profile-avatar-retry" role="status">
                        <button type="button" class="btn btn--xs btn--glass" title="<?= sanitize(__('theme.profile.retry_image')) ?>" aria-label="<?= sanitize(__('theme.profile.retry_image')) ?>">
                            <i class="fa-solid fa-rotate-right"></i>
                        </button>
                    </div>
                    <?php if ($isSelf): ?>
                        <button type="button" class="profile-avatar-upload-overlay" id="btn-toggle-avatar-modal" title="<?= sanitize(__('theme.profile.change_avatar')) ?>" aria-haspopup="dialog" aria-expanded="false">
                            <i class="fa-solid fa-camera"></i>
                        </button>
                    <?php endif; ?>
                </div>

                <div class="profile-details">
                    <div class="profile-header__badges">
                        <h1 class="profile-name"><?= sanitize($uName) ?></h1>
                        <span class="badge <?= $badgeClass ?>"><?= sanitize($uRole) ?></span>
                        <?php if ($hasActiveBan && $canModerate): ?>
                            <span class="profile-mod-ban-badge"><i class="fa-solid fa-ban"></i> <?= sanitize(__('moderation.profile_banned_badge')) ?></span>
                        <?php endif; ?>
                        <?php if ($canModerate && $targetWarningPoints > 0): ?>
                            <?php
                            $wpClass = $targetWarningPoints < 40 ? 'low' : ($targetWarningPoints < 70 ? 'medium' : 'high');
                            ?>
                            <span class="profile-mod-warning-badge profile-mod-warning-badge--<?= $wpClass ?>" title="<?= sanitize(__('moderation.profile_warning_points')) ?>">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                                <?= $targetWarningPoints ?>/100
                            </span>
                        <?php endif; ?>
                        <?php if ($uCustomTitle !== ''): ?>
                            <span class="text-xs text-muted italic"><?= sanitize($uCustomTitle) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($isSelf && $uEmail !== ''): ?>
                        <p class="profile-email"><?= sanitize($uEmail) ?></p>
                    <?php endif; ?>

                    <div class="profile-hero-meta">
                        <span class="profile-hero-meta-item">
                            <i class="fa-solid fa-users text-dim mr-1"></i>
                            <strong data-follower-count><?= number_format($followerCount) ?></strong> <?= sanitize(__('theme.profile.followers')) ?>
                        </span>
                        <span class="profile-hero-meta-item">
                            <i class="fa-solid fa-user-group text-dim mr-1"></i>
                            <strong><?= number_format($friendCount) ?></strong> <?= sanitize(__('theme.profile.friends')) ?>
                        </span>
                        <?php if ($birthdayFormatted !== ''): ?>
                            <span class="profile-hero-meta-item">
                                <i class="fa-solid fa-cake-candles text-dim mr-1"></i>
                                <?= sanitize($birthdayFormatted) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="profile-header__actions">
                <?php if ($isSelf): ?>
                    <a href="<?= sanitize(route('user.settings.index')) ?>" class="btn btn--outline btn--sm" data-action="manage-profile">
                        <i class="fa-solid fa-user-gear mr-1.5"></i><?= sanitize(__('members.manage_profile')) ?>
                    </a>
                <?php elseif ($currentUserId > 0): ?>
                    <button type="button" class="btn <?= $isFollowing ? 'btn--outline' : 'btn--primary' ?> btn--sm inline-flex items-center justify-center min-w-[120px]" data-action="follow-toggle" data-user-id="<?= $userId ?>" data-following="<?= $isFollowing ? '1' : '0' ?>" data-text-follow="<?= sanitize(__('theme.profile.follow')) ?>" data-text-unfollow="<?= sanitize(__('theme.profile.unfollow')) ?>" data-error-text="<?= sanitize(__('messages.error.title')) ?>">
                        <i class="w-4 text-center fa-solid <?= $isFollowing ? 'fa-user-minus' : 'fa-user-plus' ?> mr-1.5"></i>
                        <span class="social-btn-label"><?= sanitize($isFollowing ? __('theme.profile.unfollow') : __('theme.profile.follow')) ?></span>
                    </button>

                    <?php if ($isFriend): ?>
                        <button type="button" class="btn btn--outline btn--sm btn--danger-hover" data-action="friend-remove" data-user-id="<?= $userId ?>" data-confirm-text="<?= sanitize(__('theme.profile.friend_remove')) ?>" data-confirm-yes="<?= sanitize(__('theme.pagination.next')) ?>" data-confirm-no="<?= sanitize(__('theme.search.clear')) ?>" data-error-text="<?= sanitize(__('messages.error.title')) ?>">
                            <i class="fa-solid fa-user-check mr-1.5 text-success"></i>
                            <span><?= sanitize(__('theme.profile.friends_already')) ?></span>
                        </button>
                    <?php elseif ($outgoingRequest && $outgoingRequest->isPending()): ?>
                        <button type="button" class="btn btn--ghost btn--sm" disabled>
                            <i class="fa-solid fa-clock mr-1.5"></i>
                            <span><?= sanitize(__('theme.profile.friend_pending')) ?></span>
                        </button>
                    <?php elseif ($incomingRequest && $incomingRequest->isPending()): ?>
                        <button type="button" class="btn btn--primary btn--sm" data-action="friend-accept" data-request-id="<?= (int)$incomingRequest->id ?>" data-error-text="<?= sanitize(__('messages.error.title')) ?>">
                            <i class="fa-solid fa-check mr-1.5"></i>
                            <span><?= sanitize(__('theme.profile.friend_accept')) ?></span>
                        </button>
                        <button type="button" class="btn btn--outline btn--sm" data-action="friend-reject" data-request-id="<?= (int)$incomingRequest->id ?>" data-error-text="<?= sanitize(__('messages.error.title')) ?>">
                            <i class="fa-solid fa-xmark mr-1.5"></i>
                            <span><?= sanitize(__('theme.profile.friend_reject')) ?></span>
                        </button>
                    <?php else: ?>
                        <button type="button" class="btn btn--outline btn--sm" data-action="friend-request" data-user-id="<?= $userId ?>" data-text-pending="<?= sanitize(__('theme.profile.friend_pending')) ?>" data-error-text="<?= sanitize(__('messages.error.title')) ?>">
                            <i class="fa-solid fa-user-plus mr-1.5"></i>
                            <span class="social-btn-label"><?= sanitize(__('theme.profile.friend_add')) ?></span>
                        </button>
                    <?php endif; ?>

                    <?php if ($canSendDm): ?>
                        <a href="<?= sanitize(route('messages.index', ['user' => $userId])) ?>" class="btn btn--outline btn--sm inline-flex items-center" data-action="profile-send-dm">
                            <i class="fa-solid fa-paper-plane mr-1.5"></i>
                            <span><?= sanitize(__('theme.profile.send_dm')) ?></span>
                        </a>
                    <?php endif; ?>

                    <?php if ($canModerate && !$isSelf): ?>
                        <div class="profile-mod-dropdown" id="profile-mod-dropdown">
                            <button type="button" class="profile-mod-dropdown__trigger" id="profile-mod-trigger" aria-expanded="false" aria-haspopup="true" aria-controls="profile-mod-menu">
                                <i class="fa-solid fa-shield-halved"></i>
                                <span><?= sanitize(__('moderation.profile_actions')) ?></span>
                                <i class="fa-solid fa-chevron-down profile-mod-dropdown__arrow"></i>
                            </button>
                            <div class="profile-mod-dropdown__menu" id="profile-mod-menu" role="menu">
                                <?php if ($canWarn): ?>
                                    <button type="button" class="profile-mod-dropdown__item profile-mod-dropdown__item--warn" role="menuitem" data-mod-action="warn">
                                        <i class="fa-solid fa-triangle-exclamation"></i>
                                        <span><?= sanitize(__('moderation.profile_warn')) ?></span>
                                    </button>
                                <?php endif; ?>
                                <?php if ($canBan): ?>
                                    <?php if ($hasActiveBan): ?>
                                        <button type="button" class="profile-mod-dropdown__item profile-mod-dropdown__item--revoke" role="menuitem" data-mod-action="revoke-ban">
                                            <i class="fa-solid fa-lock-open"></i>
                                            <span><?= sanitize(__('moderation.profile_revoke_ban')) ?></span>
                                        </button>
                                    <?php else: ?>
                                        <button type="button" class="profile-mod-dropdown__item profile-mod-dropdown__item--ban" role="menuitem" data-mod-action="ban">
                                            <i class="fa-solid fa-ban"></i>
                                            <span><?= sanitize(__('moderation.profile_ban')) ?></span>
                                        </button>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php if ($canChangeRole): ?>
                                    <div class="profile-mod-dropdown__divider"></div>
                                    <button type="button" class="profile-mod-dropdown__item profile-mod-dropdown__item--role" role="menuitem" data-mod-action="change-role">
                                        <i class="fa-solid fa-user-tag"></i>
                                        <span><?= sanitize(__('moderation.profile_change_role')) ?></span>
                                    </button>
                                <?php endif; ?>
                                <div class="profile-mod-dropdown__divider"></div>
                                <button type="button" class="profile-mod-dropdown__item profile-mod-dropdown__item--info" role="menuitem" data-mod-action="info">
                                    <i class="fa-solid fa-circle-info"></i>
                                    <span><?= sanitize(__('moderation.profile_mod_history')) ?></span>
                                </button>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($isSelf): ?>
        <?php \App\Core\FileLoader::include(\App\Core\Path::themePartial('default', 'avatar-picker-modal.php'), get_defined_vars()); ?>
        <div class="profile-cover-picker-panel hidden" id="profile-cover-picker-panel">
            <div class="profile-cover-picker-header">
                <div>
                    <h3 class="page-title text-sm m-0"><?= sanitize(__('theme.profile.change_cover')) ?></h3>
                    <p class="text-xs text-muted m-0 mt-0.5"><?= sanitize(__('theme.profile.preset_cover_hint')) ?></p>
                </div>
                <button type="button" class="btn btn--ghost btn--sm" id="btn-close-cover-picker" aria-label="<?= sanitize(__('theme.profile.close')) ?>">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="profile-cover-tabs preset-main-tabs-group border-b border-subtle pb-3 mb-4" role="tablist">
                <button type="button"
                        class="profile-cover-tab-btn cover-preset-tab-btn btn btn--sm <?= ($coverType === 'image') ? 'btn--primary is-active' : 'btn--outline' ?>"
                        data-cover-tab="anime-manga"
                        role="tab"
                        aria-selected="<?= ($coverType === 'image') ? 'true' : 'false' ?>">
                    <i class="fa-solid fa-panorama mr-1.5"></i>
                    <span><?= sanitize(__('theme.profile.tab_anime_manga')) ?></span>
                </button>
                <button type="button"
                        class="profile-cover-tab-btn cover-preset-tab-btn btn btn--sm <?= ($coverType !== 'image') ? 'btn--primary is-active' : 'btn--outline' ?>"
                        data-cover-tab="gradients"
                        role="tab"
                        aria-selected="<?= ($coverType !== 'image') ? 'true' : 'false' ?>">
                    <i class="fa-solid fa-palette mr-1.5"></i>
                    <span><?= sanitize(__('theme.profile.tab_gradients')) ?></span>
                </button>
            </div>

            <div id="profile-cover-tab-anime-manga" class="profile-cover-tab-pane space-y-3 mb-6 <?= ($coverType === 'image') ? '' : 'hidden' ?>">
                <div class="preset-toolbar">
                    <div class="preset-category-filter-group">
                        <button type="button" class="profile-banner-filter-btn btn btn--xs btn--primary" data-category="all">
                            <?= sanitize(__('theme.profile.category_all')) ?>
                        </button>
                        <button type="button" class="profile-banner-filter-btn btn btn--xs btn--outline" data-category="anime">
                            <?= sanitize(__('theme.profile.category_anime')) ?>
                        </button>
                        <button type="button" class="profile-banner-filter-btn btn btn--xs btn--outline" data-category="manga">
                            <?= sanitize(__('theme.profile.category_manga')) ?>
                        </button>
                        <button type="button" class="profile-banner-filter-btn btn btn--xs btn--outline" data-category="manhwa">
                            <?= sanitize(__('theme.profile.category_manhwa')) ?>
                        </button>
                        <button type="button" class="profile-banner-filter-btn btn btn--xs btn--outline" data-category="donghua">
                            <?= sanitize(__('theme.profile.category_donghua')) ?>
                        </button>
                    </div>

                    <div class="preset-search-wrap">
                        <i class="fa-solid fa-magnifying-glass preset-search-icon"></i>
                        <input type="text"
                               id="profile-banner-search"
                               class="input input--sm preset-search-input"
                               placeholder="<?= sanitize(__('theme.profile.search_banners')) ?>"
                               autocomplete="off" />
                        <button type="button" id="profile-banner-search-clear" class="preset-search-clear hidden" aria-label="<?= sanitize(__('theme.profile.close')) ?>">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                </div>

                <div class="profile-banner-presets-grid grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 max-h-72 overflow-y-auto p-1" id="profile-banner-presets-container">
                    <?php foreach ($bannerPresets as $slug => $item): ?>
                        <?php $isActive = ($coverType === 'image' && $coverImage === 'preset:' . $slug); ?>
                        <button type="button"
                                class="profile-banner-preset-btn group <?= $isActive ? 'border-primary is-active' : '' ?>"
                                data-category="<?= sanitize($item['category']) ?>"
                                data-preset-slug="<?= sanitize($slug) ?>"
                                data-title="<?= sanitize(mb_strtolower($item['title'], 'UTF-8')) ?>"
                                title="<?= sanitize($item['title']) ?>">
                            <img src="<?= sanitize($item['url']) ?>" alt="<?= sanitize($item['title']) ?>" loading="lazy" decoding="async" />
                            <div class="profile-banner-meta">
                                <span class="profile-banner-title"><?= sanitize($item['title']) ?></span>
                                <span class="profile-banner-badge"><?= sanitize($item['category']) ?></span>
                            </div>
                            <?php if ($isActive): ?>
                                <span class="profile-banner-check-badge"><i class="fa-solid fa-check"></i></span>
                            <?php endif; ?>
                        </button>
                    <?php endforeach; ?>
                    <div id="profile-banner-empty" class="preset-empty-state hidden">
                        <i class="fa-solid fa-magnifying-glass text-2xl mb-2 block opacity-40"></i>
                        <span><?= sanitize(__('theme.profile.no_results')) ?></span>
                    </div>
                </div>
            </div>

            <div id="profile-cover-tab-gradients" class="profile-cover-tab-pane mb-6 <?= ($coverType !== 'image') ? '' : 'hidden' ?>">
                <div class="gradient-picker-grid">
                    <?php foreach ($coverPresets as $presetKey => $presetCss): ?>
                        <?php $isActive = ($coverType === 'gradient' && $coverGradient === $presetKey); ?>
                        <button type="button" class="gradient-picker-item <?= $isActive ? 'is-active' : '' ?>" data-gradient-key="<?= sanitize($presetKey) ?>" data-gradient-swatch="<?= sanitize($presetKey) ?>" title="<?= sanitize(ucwords(str_replace('_', ' ', $presetKey))) ?>">
                            <span class="gradient-check">
                                <i class="fa-solid fa-check text-xs"></i>
                            </span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="profile-cover-upload-section pt-4 border-t border-subtle flex flex-wrap items-center justify-between gap-4">
                <?php if ($canUploadCover): ?>
                    <div class="flex items-center gap-3">
                        <label for="profile-cover-input" class="btn btn--outline btn--sm cursor-pointer">
                            <i class="fa-solid fa-cloud-arrow-up mr-1.5"></i>
                            <span><?= sanitize(__('theme.profile.upload_cover_image')) ?></span>
                            <input type="file" id="profile-cover-input" name="cover" accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only" />
                        </label>
                        <span class="text-xs text-muted"><?= sanitize(__('theme.profile.max_size_cover')) ?></span>
                    </div>
                <?php else: ?>
                    <div class="profile-permission-notice">
                        <i class="fa-solid fa-circle-info text-primary"></i>
                        <span><?= sanitize(__('permissions.profile.cover_upload_denied')) ?></span>
                    </div>
                <?php endif; ?>

                <button type="button" class="btn btn--ghost btn--sm btn--danger-hover <?= ($coverType === 'image') ? '' : 'hidden' ?>" id="btn-remove-custom-cover">
                    <i class="fa-regular fa-trash-can mr-1.5"></i>
                    <span><?= sanitize(__('theme.profile.remove_cover')) ?></span>
                </button>
            </div>
        </div>
    <?php endif; ?>

    <div class="profile-stats-grid">
        <div class="profile-stat-card profile-stat-card--joined">
            <div class="profile-stat-icon profile-stat-icon--joined">
                <i class="fa-regular fa-calendar" aria-hidden="true"></i>
            </div>
            <div class="profile-stat-info">
                <span class="profile-stat-label"><?= sanitize(__('theme.profile.joined_date')) ?></span>
                <span class="profile-stat-value"><?= sanitize(function_exists('format_localized_date') ? format_localized_date($uJoined) : substr($uJoined, 0, 10)) ?></span>
            </div>
        </div>
        <div class="profile-stat-card profile-stat-card--reputation">
            <div class="profile-stat-icon profile-stat-icon--reputation">
                <i class="fa-solid fa-award" aria-hidden="true"></i>
            </div>
            <div class="profile-stat-info">
                <span class="profile-stat-label"><?= sanitize(__('theme.profile.reputation_points')) ?></span>
                <span class="profile-stat-value profile-stat-value--primary"><?= number_format($uRep) ?></span>
            </div>
        </div>
        <div class="profile-stat-card profile-stat-card--threads">
            <div class="profile-stat-icon profile-stat-icon--threads">
                <i class="fa-solid fa-comments" aria-hidden="true"></i>
            </div>
            <div class="profile-stat-info">
                <span class="profile-stat-label"><?= sanitize(__('theme.profile.threads')) ?></span>
                <span class="profile-stat-value"><?= number_format(count($userThreads)) ?></span>
            </div>
        </div>
        <div class="profile-stat-card profile-stat-card--posts">
            <div class="profile-stat-icon profile-stat-icon--posts">
                <i class="fa-solid fa-pen-nib" aria-hidden="true"></i>
            </div>
            <div class="profile-stat-info">
                <span class="profile-stat-label"><?= sanitize(__('theme.profile.total_posts')) ?></span>
                <span class="profile-stat-value"><?= number_format($uPostCount > 0 ? $uPostCount : count($userPosts)) ?></span>
            </div>
        </div>
    </div>

    <?php
    $activeTab = (string)($activeTab ?? 'threads');
    $allowedTabs = ['threads', 'posts', 'followers', 'friends', 'visitors', 'about'];
    if (!in_array($activeTab, $allowedTabs, true)) {
        $activeTab = 'threads';
    }
    ?>
    <div class="tabs" data-profile-user-id="<?= $userId ?>">
        <div class="profile-tabs-track" id="profile-tabs-track" data-profile-tabs-track>
            <button type="button" class="profile-tabs-nav-btn profile-tabs-nav-btn--prev" data-profile-tabs-nav="prev" aria-label="<?= sanitize(__('theme.pagination.previous')) ?>" aria-controls="profile-tabs-nav" disabled>
                <i class="fa-solid fa-chevron-left"></i>
            </button>
            <ul class="tabs-nav profile-tabs-nav" id="profile-tabs-nav" role="tablist">
                <li class="tab-item">
                    <button type="button" class="tab-link <?= ($activeTab === 'threads') ? 'tab-link--active' : '' ?>" data-target="#tab-threads" data-tab="threads" role="tab" aria-selected="<?= ($activeTab === 'threads') ? 'true' : 'false' ?>">
                        <i class="fa-solid fa-comments text-xs"></i>
                        <span><?= sanitize(__('theme.profile.threads')) ?></span>
                        <span class="tab-count"><?= count($userThreads) ?></span>
                    </button>
                </li>
                <li class="tab-item">
                    <button type="button" class="tab-link <?= ($activeTab === 'posts') ? 'tab-link--active' : '' ?>" data-target="#tab-posts" data-tab="posts" role="tab" aria-selected="<?= ($activeTab === 'posts') ? 'true' : 'false' ?>">
                        <i class="fa-solid fa-pen-nib text-xs"></i>
                        <span><?= sanitize(__('theme.profile.posts')) ?></span>
                        <span class="tab-count"><?= count($userPosts) ?></span>
                    </button>
                </li>
                <li class="tab-item">
                    <button type="button" class="tab-link <?= ($activeTab === 'followers') ? 'tab-link--active' : '' ?>" data-target="#tab-followers" data-tab="followers" role="tab" aria-selected="<?= ($activeTab === 'followers') ? 'true' : 'false' ?>">
                        <i class="fa-solid fa-users text-xs"></i>
                        <span><?= sanitize(__('theme.profile.followers')) ?></span>
                        <span class="tab-count"><?= $followerCount ?></span>
                    </button>
                </li>
                <li class="tab-item">
                    <button type="button" class="tab-link <?= ($activeTab === 'friends') ? 'tab-link--active' : '' ?>" data-target="#tab-friends" data-tab="friends" role="tab" aria-selected="<?= ($activeTab === 'friends') ? 'true' : 'false' ?>">
                        <i class="fa-solid fa-user-group text-xs"></i>
                        <span><?= sanitize(__('theme.profile.friends')) ?></span>
                        <span class="tab-count"><?= $canViewFriends ? $friendCount : '–' ?></span>
                    </button>
                </li>
                <?php if ($showVisitorsTab): ?>
                    <li class="tab-item">
                        <button type="button" class="tab-link <?= ($activeTab === 'visitors') ? 'tab-link--active' : '' ?>" data-target="#tab-visitors" data-tab="visitors" role="tab" aria-selected="<?= ($activeTab === 'visitors') ? 'true' : 'false' ?>">
                            <i class="fa-solid fa-eye text-xs"></i>
                            <span><?= sanitize(__('theme.profile.visitors')) ?></span>
                            <span class="tab-count"><?= $visitorCount ?></span>
                        </button>
                    </li>
                <?php endif; ?>
                <li class="tab-item">
                    <button type="button" class="tab-link <?= ($activeTab === 'about') ? 'tab-link--active' : '' ?>" data-target="#tab-about" data-tab="about" role="tab" aria-selected="<?= ($activeTab === 'about') ? 'true' : 'false' ?>">
                        <i class="fa-solid fa-address-card text-xs"></i>
                        <span><?= sanitize(__('theme.profile.about')) ?></span>
                    </button>
                </li>
            </ul>
            <button type="button" class="profile-tabs-nav-btn profile-tabs-nav-btn--next" data-profile-tabs-nav="next" aria-label="<?= sanitize(__('theme.pagination.next')) ?>" aria-controls="profile-tabs-nav" disabled>
                <i class="fa-solid fa-chevron-right"></i>
            </button>
        </div>

        <div class="tab-content">
            <div class="tab-pane <?= ($activeTab === 'threads') ? 'active' : '' ?>" id="tab-threads" data-tab="threads" data-loaded="<?= ($activeTab === 'threads') ? '1' : '0' ?>" data-error-text="<?= sanitize(__('theme.profile.tab_error')) ?>" role="tabpanel">
                <?php if ($activeTab === 'threads'): ?>
                    <?php load_partial('user/partials/tabs/tab-threads', get_defined_vars()); ?>
                <?php else: ?>
                    <?php load_partial('user/partials/tabs/tab-skeleton', get_defined_vars()); ?>
                <?php endif; ?>
            </div>

            <div class="tab-pane <?= ($activeTab === 'posts') ? 'active' : '' ?>" id="tab-posts" data-tab="posts" data-loaded="<?= ($activeTab === 'posts') ? '1' : '0' ?>" data-error-text="<?= sanitize(__('theme.profile.tab_error')) ?>" role="tabpanel">
                <?php if ($activeTab === 'posts'): ?>
                    <?php load_partial('user/partials/tabs/tab-posts', get_defined_vars()); ?>
                <?php else: ?>
                    <?php load_partial('user/partials/tabs/tab-skeleton', get_defined_vars()); ?>
                <?php endif; ?>
            </div>

            <div class="tab-pane <?= ($activeTab === 'followers') ? 'active' : '' ?>" id="tab-followers" data-tab="followers" data-loaded="<?= ($activeTab === 'followers') ? '1' : '0' ?>" data-error-text="<?= sanitize(__('theme.profile.tab_error')) ?>" role="tabpanel">
                <?php if ($activeTab === 'followers'): ?>
                    <?php load_partial('user/partials/tabs/tab-followers', get_defined_vars()); ?>
                <?php else: ?>
                    <?php load_partial('user/partials/tabs/tab-skeleton', get_defined_vars()); ?>
                <?php endif; ?>
            </div>

            <div class="tab-pane <?= ($activeTab === 'friends') ? 'active' : '' ?>" id="tab-friends" data-tab="friends" data-loaded="<?= ($activeTab === 'friends') ? '1' : '0' ?>" data-error-text="<?= sanitize(__('theme.profile.tab_error')) ?>" role="tabpanel">
                <?php if ($activeTab === 'friends'): ?>
                    <?php load_partial('user/partials/tabs/tab-friends', get_defined_vars()); ?>
                <?php else: ?>
                    <?php load_partial('user/partials/tabs/tab-skeleton', get_defined_vars()); ?>
                <?php endif; ?>
            </div>

            <?php if ($showVisitorsTab): ?>
                <div class="tab-pane <?= ($activeTab === 'visitors') ? 'active' : '' ?>" id="tab-visitors" data-tab="visitors" data-loaded="<?= ($activeTab === 'visitors') ? '1' : '0' ?>" data-error-text="<?= sanitize(__('theme.profile.tab_error')) ?>" role="tabpanel">
                    <?php if ($activeTab === 'visitors'): ?>
                        <?php load_partial('user/partials/tabs/tab-visitors', get_defined_vars()); ?>
                    <?php else: ?>
                        <?php load_partial('user/partials/tabs/tab-skeleton', get_defined_vars()); ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="tab-pane <?= ($activeTab === 'about') ? 'active' : '' ?>" id="tab-about" data-tab="about" data-loaded="<?= ($activeTab === 'about') ? '1' : '0' ?>" data-error-text="<?= sanitize(__('theme.profile.tab_error')) ?>" role="tabpanel">
                <?php if ($activeTab === 'about'): ?>
                    <?php load_partial('user/partials/tabs/tab-about', get_defined_vars()); ?>
                <?php else: ?>
                    <?php load_partial('user/partials/tabs/tab-skeleton', get_defined_vars()); ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($canModerate && !$isSelf): ?>
    <?php load_partial('user/partials/profile-moderation-modals', get_defined_vars()); ?>
<?php endif; ?>
