<?php

declare(strict_types=1);

?>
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
            <div class="profile-avatar-wrap image-loader-wrap <?= $uAvatar === '' ? 'is-loaded' : 'is-loading' ?>" id="profile-avatar-wrap" data-user-avatar>
                <div class="avatar-fallback <?= $uAvatar !== '' ? 'hidden' : '' ?>" id="profile-avatar-fallback" data-avatar-fallback><?= sanitize($initials) ?></div>
                <img src="<?= sanitize($uAvatar) ?>" alt="<?= sanitize($uName) ?>" data-avatar-img class="profile-avatar user-avatar-img <?= $uAvatar === '' ? 'hidden' : '' ?>" id="profile-avatar-img" loading="lazy" />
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
