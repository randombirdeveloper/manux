<?php

declare(strict_types=1);

use App\Domain\Entities\Role;
use App\Domain\Entities\UserPrivacySetting;

\App\View\Theme\StyleLoader::getInstance()->enqueue('profile_social_js');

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
$coverType = (string)($coverType ?? ($user->cover_type ?? 'gradient'));
$coverGradient = (string)($coverGradient ?? ($user->cover_gradient ?? 'sunset_blaze'));
$coverImage = (string)($coverImage ?? ($user->cover_image ?? ''));
$coverUrl = (string)($coverUrl ?? (\App\Core\UploadPathConfig::getCoverUrl($user->cover_image ?? null) ?? ''));
$avatarUrl = (string)($avatarUrl ?? (\App\Core\UploadPathConfig::getAvatarUrl($user->avatar ?? null) ?? ''));
if ($avatarUrl !== '') {
    $uAvatar = $avatarUrl;
}
?>
<div class="site-container py-6">
    <div class="profile-hero">
        <div class="profile-cover" id="profile-cover-banner" data-gradient="<?= sanitize($coverGradient) ?>" data-cover-type="<?= sanitize($coverType) ?>">
            <div class="profile-cover__img-wrap" id="profile-cover-img-wrap">
                <img src="<?= sanitize($coverUrl) ?>" alt="<?= sanitize($uName) ?>" class="profile-cover__img" id="profile-cover-img" />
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
                <div class="profile-avatar-wrap">
                    <img src="<?= sanitize($uAvatar !== '' ? $uAvatar : '/assets/images/default-avatar.svg') ?>" alt="<?= sanitize($uName) ?>" class="profile-avatar <?= $uAvatar === '' ? 'hidden' : '' ?>" id="profile-avatar-img" />
                    <div class="avatar-fallback <?= $uAvatar !== '' ? 'hidden' : '' ?>" id="profile-avatar-fallback"><?= sanitize($initials) ?></div>
                    <?php if ($isSelf): ?>
                        <label for="profile-avatar-input" class="profile-avatar-upload-overlay" title="<?= sanitize(__('theme.profile.upload_avatar')) ?>" tabindex="0" role="button">
                            <i class="fa-solid fa-camera"></i>
                            <input type="file" id="profile-avatar-input" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only" />
                        </label>
                    <?php endif; ?>
                </div>

                <div class="profile-details">
                    <div class="profile-header__badges">
                        <h1 class="profile-name"><?= sanitize($uName) ?></h1>
                        <span class="badge <?= $badgeClass ?>"><?= sanitize($uRole) ?></span>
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
                    <button type="button" class="btn <?= $isFollowing ? 'btn--outline' : 'btn--primary' ?> btn--sm" data-action="follow-toggle" data-user-id="<?= $userId ?>" data-following="<?= $isFollowing ? '1' : '0' ?>" data-text-follow="<?= sanitize(__('theme.profile.follow')) ?>" data-text-unfollow="<?= sanitize(__('theme.profile.unfollow')) ?>" data-error-text="<?= sanitize(__('messages.error.title')) ?>">
                        <i class="fa-solid <?= $isFollowing ? 'fa-user-minus' : 'fa-user-plus' ?> mr-1.5"></i>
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
                        <button type="button" class="btn btn--outline btn--sm" data-action="open-dm" data-recipient-id="<?= $userId ?>" data-recipient-name="<?= sanitize($uName) ?>">
                            <i class="fa-solid fa-paper-plane mr-1.5"></i>
                            <span><?= sanitize(__('theme.profile.send_dm')) ?></span>
                        </button>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($isSelf): ?>
        <div class="profile-cover-picker-panel hidden" id="profile-cover-picker-panel">
            <div class="profile-cover-picker-header">
                <div>
                    <h3 class="page-title text-sm m-0"><?= sanitize(__('theme.profile.change_cover')) ?></h3>
                    <p class="text-xs text-muted m-0 mt-0.5"><?= sanitize(__('theme.profile.choose_gradient')) ?></p>
                </div>
                <button type="button" class="btn btn--ghost btn--sm" id="btn-close-cover-picker" aria-label="<?= sanitize(__('theme.profile.close')) ?>">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="gradient-picker-grid mb-6">
                <?php foreach ($coverPresets as $presetKey => $presetCss): ?>
                    <?php $isActive = ($coverType === 'gradient' && $coverGradient === $presetKey); ?>
                    <button type="button" class="gradient-picker-item <?= $isActive ? 'is-active' : '' ?>" data-gradient-key="<?= sanitize($presetKey) ?>" data-gradient-swatch="<?= sanitize($presetKey) ?>" title="<?= sanitize(ucwords(str_replace('_', ' ', $presetKey))) ?>">
                        <span class="gradient-check">
                            <i class="fa-solid fa-check text-xs"></i>
                        </span>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="profile-cover-upload-section pt-4 border-t border-subtle flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <label for="profile-cover-input" class="btn btn--outline btn--sm cursor-pointer">
                        <i class="fa-solid fa-cloud-arrow-up mr-1.5"></i>
                        <span><?= sanitize(__('theme.profile.upload_cover_image')) ?></span>
                        <input type="file" id="profile-cover-input" name="cover" accept="image/jpeg,image/png,image/webp,image/gif" class="sr-only" />
                    </label>
                    <span class="text-xs text-muted"><?= sanitize(__('theme.profile.max_size_cover')) ?></span>
                </div>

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

    <div class="tabs">
        <ul class="tabs-nav" role="tablist">
            <li class="tab-item">
                <button type="button" class="tab-link tab-link--active" data-target="#tab-threads" role="tab" aria-selected="true">
                    <i class="fa-solid fa-comments text-xs"></i>
                    <span><?= sanitize(__('theme.profile.threads')) ?></span>
                    <span class="tab-count"><?= count($userThreads) ?></span>
                </button>
            </li>
            <li class="tab-item">
                <button type="button" class="tab-link" data-target="#tab-posts" role="tab" aria-selected="false">
                    <i class="fa-solid fa-pen-nib text-xs"></i>
                    <span><?= sanitize(__('theme.profile.posts')) ?></span>
                    <span class="tab-count"><?= count($userPosts) ?></span>
                </button>
            </li>
            <li class="tab-item">
                <button type="button" class="tab-link" data-target="#tab-followers" role="tab" aria-selected="false">
                    <i class="fa-solid fa-users text-xs"></i>
                    <span><?= sanitize(__('theme.profile.followers')) ?></span>
                    <span class="tab-count"><?= $followerCount ?></span>
                </button>
            </li>
            <li class="tab-item">
                <button type="button" class="tab-link" data-target="#tab-friends" role="tab" aria-selected="false">
                    <i class="fa-solid fa-user-group text-xs"></i>
                    <span><?= sanitize(__('theme.profile.friends')) ?></span>
                    <span class="tab-count"><?= $canViewFriends ? $friendCount : '–' ?></span>
                </button>
            </li>
            <?php if ($showVisitorsTab): ?>
                <li class="tab-item">
                    <button type="button" class="tab-link" data-target="#tab-visitors" role="tab" aria-selected="false">
                        <i class="fa-solid fa-eye text-xs"></i>
                        <span><?= sanitize(__('theme.profile.visitors')) ?></span>
                        <span class="tab-count"><?= $visitorCount ?></span>
                    </button>
                </li>
            <?php endif; ?>
            <li class="tab-item">
                <button type="button" class="tab-link" data-target="#tab-about" role="tab" aria-selected="false">
                    <i class="fa-solid fa-address-card text-xs"></i>
                    <span><?= sanitize(__('theme.profile.about')) ?></span>
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane active" id="tab-threads" role="tabpanel">
                <?php if (empty($userThreads)): ?>
                    <?= render_status_card([
                        'variant' => 'info',
                        'icon' => 'fa-solid fa-comments',
                        'title' => __('theme.profile.no_threads'),
                        'message' => __('theme.profile.no_threads_desc'),
                    ]) ?>
                <?php else: ?>
                    <div class="card profile-thread-list">
                        <?php foreach ($userThreads as $th): ?>
                            <?php
                            $thObj = is_object($th);
                            $thId = (int)($thObj ? ($th->id ?? 0) : ($th['id'] ?? 0));
                            $thTitle = (string)($thObj ? ($th->title ?? '') : ($th['title'] ?? ''));
                            $thReplies = (int)($thObj ? ($th->reply_count ?? ($th->replies_count ?? 0)) : ($th['reply_count'] ?? ($th['replies_count'] ?? 0)));
                            $thViews = (int)($thObj ? ($th->views ?? ($th->views_count ?? 0)) : ($th['views'] ?? ($th['views_count'] ?? 0)));
                            $thDate = (string)($thObj ? ($th->created_at ?? '') : ($th['created_at'] ?? ''));
                            $rawThAvatar = $thObj ? ($th->author_avatar ?? ($th->avatar ?? null)) : ($th['author_avatar'] ?? ($th['avatar'] ?? null));
                            $itemThAvatar = !empty($rawThAvatar) ? \App\Core\UploadPathConfig::getAvatarUrl((string)$rawThAvatar) : $uAvatar;
                            $thUrl = thread_url($th);
                            ?>
                            <a href="<?= sanitize($thUrl) ?>" class="profile-thread-item">
                                <div class="profile-thread-item__avatar">
                                    <?php if ($itemThAvatar !== ''): ?>
                                        <img src="<?= sanitize($itemThAvatar) ?>" alt="<?= sanitize($uName) ?>" class="profile-item-avatar" />
                                    <?php else: ?>
                                        <div class="avatar-fallback avatar-fallback--sm profile-item-avatar"><?= sanitize($initials) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="profile-thread-item__main">
                                    <span class="profile-thread-item__title">
                                        <?= \App\Services\TextPresenter::normalizeTitle($thTitle) ?>
                                    </span>
                                    <span class="profile-thread-item__date"><?= sanitize(function_exists('format_localized_date') ? format_localized_date($thDate) : substr($thDate, 0, 10)) ?></span>
                                </div>
                                <div class="profile-thread-item__meta flex items-center gap-2">
                                    <span class="counter-badge counter-badge--replies" title="<?= sanitize(__('components.forum.replies')) ?>">
                                        <i class="fa-regular fa-message"></i>
                                        <span><?= $thReplies ?></span>
                                    </span>
                                    <span class="counter-badge counter-badge--views" title="<?= sanitize(__('components.forum.views')) ?>">
                                        <i class="fa-regular fa-eye"></i>
                                        <span><?= $thViews ?></span>
                                    </span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tab-pane" id="tab-posts" role="tabpanel">
                <?php if (empty($userPosts)): ?>
                    <?= render_status_card([
                        'variant' => 'info',
                        'icon' => 'fa-solid fa-pen-nib',
                        'title' => __('theme.profile.no_posts'),
                        'message' => __('theme.profile.no_posts_desc'),
                    ]) ?>
                <?php else: ?>
                    <div class="card profile-thread-list">
                        <?php foreach ($userPosts as $p): ?>
                            <?php
                            $pObj = is_object($p);
                            $pId = (int)($pObj ? ($p->id ?? 0) : ($p['id'] ?? 0));
                            $pThreadId = (int)($pObj ? ($p->thread_id ?? 0) : ($p['thread_id'] ?? 0));
                            $pContent = (string)($pObj ? ($p->content ?? '') : ($p['content'] ?? ''));
                            $pDate = (string)($pObj ? ($p->created_at ?? '') : ($p['created_at'] ?? ''));
                            $rawPAvatar = $pObj ? ($p->author_avatar ?? ($p->avatar ?? null)) : ($p['author_avatar'] ?? ($p['avatar'] ?? null));
                            $itemPAvatar = !empty($rawPAvatar) ? \App\Core\UploadPathConfig::getAvatarUrl((string)$rawPAvatar) : $uAvatar;
                            $snippet = mb_substr(strip_tags($pContent), 0, 140, 'UTF-8');
                            $pUrl = thread_url($pThreadId, [], 'post-' . $pId);
                            ?>
                            <a href="<?= sanitize($pUrl) ?>" class="profile-thread-item">
                                <div class="profile-thread-item__avatar">
                                    <?php if ($itemPAvatar !== ''): ?>
                                        <img src="<?= sanitize($itemPAvatar) ?>" alt="<?= sanitize($uName) ?>" class="profile-item-avatar" />
                                    <?php else: ?>
                                        <div class="avatar-fallback avatar-fallback--sm profile-item-avatar"><?= sanitize($initials) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="profile-thread-item__main">
                                    <span class="profile-thread-item__title text-sm">
                                        <?= sanitize($snippet !== '' ? $snippet : '...') ?>
                                    </span>
                                    <span class="profile-thread-item__date"><?= sanitize(function_exists('format_localized_date') ? format_localized_date($pDate) : substr($pDate, 0, 10)) ?></span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tab-pane" id="tab-followers" role="tabpanel">
                <?php if (empty($userFollowers)): ?>
                    <?= render_status_card([
                        'variant' => 'purple',
                        'icon' => 'fa-solid fa-users',
                        'title' => __('theme.profile.no_followers'),
                        'message' => __('theme.profile.no_followers_desc'),
                    ]) ?>
                <?php else: ?>
                    <div class="profile-user-grid">
                        <?php foreach ($userFollowers as $follower): ?>
                            <?php
                            $fId = (int)($follower['id'] ?? 0);
                            $fName = (string)($follower['username'] ?? '');
                            $fAvatar = (string)($follower['avatar'] ?? '');
                            $fTitle = (string)($follower['custom_title'] ?? '');
                            $fRep = (int)($follower['reputation'] ?? 0);
                            $fInitials = mb_strtoupper(mb_substr($fName !== '' ? $fName : 'U', 0, 2, 'UTF-8'), 'UTF-8');
                            $fUrl = route('user.profile', ['username' => $fName, 'id' => (string)$fId]);
                            ?>
                            <a href="<?= sanitize($fUrl) ?>" class="profile-user-card">
                                <div class="profile-user-card__avatar">
                                    <?php if ($fAvatar !== ''): ?>
                                        <img src="<?= sanitize($fAvatar) ?>" alt="<?= sanitize($fName) ?>" />
                                    <?php else: ?>
                                        <div class="avatar-fallback"><?= sanitize($fInitials) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="profile-user-card__info">
                                    <span class="profile-user-card__name"><?= sanitize($fName) ?></span>
                                    <?php if ($fTitle !== ''): ?>
                                        <span class="profile-user-card__title"><?= sanitize($fTitle) ?></span>
                                    <?php endif; ?>
                                    <span class="profile-user-card__rep">
                                        <i class="fa-solid fa-award mr-1"></i><?= number_format($fRep) ?>
                                    </span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="tab-pane" id="tab-friends" role="tabpanel">
                <?php if (!$canViewFriends): ?>
                    <?= render_status_card([
                        'variant' => 'purple',
                        'icon' => 'fa-solid fa-lock',
                        'title' => __('theme.profile.friends_hidden'),
                        'message' => __('theme.profile.friends_hidden_desc'),
                    ]) ?>
                <?php elseif (empty($userFriends)): ?>
                    <?= render_status_card([
                        'variant' => 'purple',
                        'icon' => 'fa-solid fa-user-group',
                        'title' => __('theme.profile.no_friends'),
                        'message' => __('theme.profile.no_friends_desc'),
                    ]) ?>
                <?php else: ?>
                    <div class="profile-user-grid">
                        <?php foreach ($userFriends as $friend): ?>
                            <?php
                            $frId = (int)($friend['id'] ?? 0);
                            $frName = (string)($friend['username'] ?? '');
                            $frAvatar = (string)($friend['avatar'] ?? '');
                            $frTitle = (string)($friend['custom_title'] ?? '');
                            $frRep = (int)($friend['reputation'] ?? 0);
                            $frInitials = mb_strtoupper(mb_substr($frName !== '' ? $frName : 'U', 0, 2, 'UTF-8'), 'UTF-8');
                            $frUrl = route('user.profile', ['username' => $frName, 'id' => (string)$frId]);
                            ?>
                            <a href="<?= sanitize($frUrl) ?>" class="profile-user-card">
                                <div class="profile-user-card__avatar">
                                    <?php if ($frAvatar !== ''): ?>
                                        <img src="<?= sanitize($frAvatar) ?>" alt="<?= sanitize($frName) ?>" />
                                    <?php else: ?>
                                        <div class="avatar-fallback"><?= sanitize($frInitials) ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="profile-user-card__info">
                                    <span class="profile-user-card__name"><?= sanitize($frName) ?></span>
                                    <?php if ($frTitle !== ''): ?>
                                        <span class="profile-user-card__title"><?= sanitize($frTitle) ?></span>
                                    <?php endif; ?>
                                    <span class="profile-user-card__rep">
                                        <i class="fa-solid fa-award mr-1"></i><?= number_format($frRep) ?>
                                    </span>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($showVisitorsTab): ?>
                <div class="tab-pane" id="tab-visitors" role="tabpanel">
                    <?php if (empty($userVisitors)): ?>
                        <?= render_status_card([
                            'variant' => 'purple',
                            'icon' => 'fa-solid fa-eye',
                            'title' => __('theme.profile.no_visitors'),
                            'message' => __('theme.profile.no_visitors_desc'),
                        ]) ?>
                    <?php else: ?>
                        <div class="profile-user-grid">
                            <?php foreach ($userVisitors as $visitor): ?>
                                <?php
                                $vId = (int)($visitor['id'] ?? 0);
                                $vName = (string)($visitor['username'] ?? '');
                                $vAvatar = (string)($visitor['avatar'] ?? '');
                                $vTitle = (string)($visitor['custom_title'] ?? '');
                                $vDate = (string)($visitor['visited_at'] ?? '');
                                $vInitials = mb_strtoupper(mb_substr($vName !== '' ? $vName : 'U', 0, 2, 'UTF-8'), 'UTF-8');
                                $vUrl = route('user.profile', ['username' => $vName, 'id' => (string)$vId]);
                                ?>
                                <a href="<?= sanitize($vUrl) ?>" class="profile-user-card">
                                    <div class="profile-user-card__avatar">
                                        <?php if ($vAvatar !== ''): ?>
                                            <img src="<?= sanitize($vAvatar) ?>" alt="<?= sanitize($vName) ?>" />
                                        <?php else: ?>
                                            <div class="avatar-fallback"><?= sanitize($vInitials) ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="profile-user-card__info">
                                        <span class="profile-user-card__name"><?= sanitize($vName) ?></span>
                                        <?php if ($vTitle !== ''): ?>
                                            <span class="profile-user-card__title"><?= sanitize($vTitle) ?></span>
                                        <?php endif; ?>
                                        <span class="profile-user-card__date text-xs text-muted">
                                            <i class="fa-regular fa-clock mr-1"></i><?= sanitize(function_exists('format_localized_date') ? format_localized_date($vDate) : substr($vDate, 0, 10)) ?>
                                        </span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="tab-pane" id="tab-about" role="tabpanel">
                <?php if ($birthdayFormatted === '' && $uSignature === ''): ?>
                    <?= render_status_card([
                        'variant' => 'neutral',
                        'icon' => 'fa-solid fa-address-card',
                        'title' => __('theme.profile.about'),
                        'message' => __('theme.profile.about_empty'),
                    ]) ?>
                <?php else: ?>
                    <div class="profile-about-card">
                        <?php if ($birthdayFormatted !== ''): ?>
                            <div class="profile-about-field">
                                <span class="profile-about-label">
                                    <i class="fa-solid fa-cake-candles text-primary"></i>
                                    <span><?= sanitize(__('theme.profile.birthday')) ?></span>
                                </span>
                                <span class="profile-about-value"><?= sanitize($birthdayFormatted) ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($uSignature !== ''): ?>
                            <div class="profile-about-signature-wrap">
                                <span class="profile-about-label">
                                    <i class="fa-solid fa-signature text-primary"></i>
                                    <span><?= sanitize(__('theme.postbit.signature')) ?></span>
                                </span>
                                <div class="profile-about-signature">
                                    <?= nl2br(sanitize($uSignature)) ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
