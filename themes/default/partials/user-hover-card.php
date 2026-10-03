<?php

declare(strict_types=1);

$currentUserId = function_exists('current_user_id') ? (current_user_id() ?? 0) : 0;
$blockPluginEnabled = function_exists('plugin_active') ? plugin_active('user_block') : false;
$socialPluginEnabled = function_exists('plugin_active') ? plugin_active('social_relations') : false;
$dmPluginEnabled = function_exists('plugin_active') ? plugin_active('direct_message') : false;

$userCardI18n = [
    'block' => (string)__('theme.user_card.block'),
    'unblock' => (string)__('theme.user_card.unblock'),
    'blockConfirm' => (string)__('theme.user_card.block_confirm'),
    'blockedSuccess' => (string)__('theme.user_card.blocked_success'),
    'unblockedSuccess' => (string)__('theme.user_card.unblocked_success'),
    'blockTitle' => (string)__('theme.user_card.block_title'),
    'confirmBtn' => (string)__('theme.user_card.confirm_btn'),
    'cancelBtn' => (string)__('theme.user_card.cancel_btn'),
    'unauthorized' => (string)__('theme.user_card.unauthorized'),
    'forbidden' => (string)__('theme.user_card.forbidden'),
    'rateLimited' => (string)__('theme.user_card.rate_limited'),
    'blockedNotice' => (string)__('theme.user_card.blocked_notice'),
    'showContent' => (string)__('theme.user_card.show_content'),
    'hideContent' => (string)__('theme.user_card.hide_content'),
    'follow' => (string)__('theme.user_card.follow'),
    'unfollow' => (string)__('theme.user_card.unfollow'),
    'following' => (string)__('theme.user_card.following'),
    'addFriend' => (string)__('theme.user_card.add_friend'),
    'friendRequestSent' => (string)__('theme.user_card.friend_request_sent'),
    'incomingRequestNotice' => (string)__('theme.user_card.incoming_request_notice'),
    'accept' => (string)__('theme.user_card.accept'),
    'reject' => (string)__('theme.user_card.reject'),
    'areFriends' => (string)__('theme.user_card.are_friends'),
    'removeFriend' => (string)__('theme.user_card.remove_friend'),
    'removeFriendConfirm' => (string)__('theme.user_card.remove_friend_confirm'),
    'removeFriendTitle' => (string)__('theme.user_card.remove_friend_title'),
    'removeFriendBtn' => (string)__('theme.user_card.remove_friend_btn'),
    'friendRemovedSuccess' => (string)__('theme.user_card.friend_removed_success'),
    'friendAcceptedSuccess' => (string)__('theme.user_card.friend_accepted_success'),
    'friendRejectedSuccess' => (string)__('theme.user_card.friend_rejected_success'),
    'friendRequestSentSuccess' => (string)__('theme.user_card.friend_request_sent_success'),
    'loading' => (string)__('theme.user_card.loading'),
    'retry' => (string)__('theme.user_card.retry'),
    'operationFailed' => (string)__('theme.user_card.operation_failed'),
];
?>
<dialog id="user-hover-card"
     class="user-hover-card"
     aria-labelledby="user-card-name"
     aria-modal="false"
     aria-hidden="true"
     tabindex="-1"
     data-current-user-id="<?= $currentUserId ?>"
     data-login-url="<?= sanitize(function_exists('route') ? route('login') : '/login') ?>"
     data-messages-url="<?= sanitize(function_exists('route') ? route('messages.index') : '/messages') ?>"
     data-block-enabled="<?= $blockPluginEnabled ? 'true' : 'false' ?>"
     data-social-enabled="<?= $socialPluginEnabled ? 'true' : 'false' ?>"
     data-dm-enabled="<?= $dmPluginEnabled ? 'true' : 'false' ?>"
     data-relationship-url="<?= sanitize(function_exists('route') ? route('api.v1.get.social.relationship', ['id' => ':id']) : '/api/v1/social/relationship/:id') ?>"
     data-follow-url="<?= sanitize(function_exists('route') ? route('api.v1.post.social.follow', ['id' => ':id']) : '/api/v1/social/follow/:id') ?>"
     data-unfollow-url="<?= sanitize(function_exists('route') ? route('api.v1.post.social.unfollow', ['id' => ':id']) : '/api/v1/social/unfollow/:id') ?>"
     data-friend-request-url="<?= sanitize(function_exists('route') ? route('api.v1.post.social.friend_request', ['id' => ':id']) : '/api/v1/social/friend-request/:id') ?>"
     data-friend-accept-url="<?= sanitize(function_exists('route') ? route('api.v1.post.social.friend_accept', ['id' => ':id']) : '/api/v1/social/friend-accept/:id') ?>"
     data-friend-reject-url="<?= sanitize(function_exists('route') ? route('api.v1.post.social.friend_reject', ['id' => ':id']) : '/api/v1/social/friend-reject/:id') ?>"
     data-friend-remove-url="<?= sanitize(function_exists('route') ? route('api.v1.post.social.friend_remove', ['id' => ':id']) : '/api/v1/social/friend-remove/:id') ?>"
     data-block-url="/api/v1/user-blocks"
     data-unblock-url="/api/v1/user-blocks/:id"
     data-i18n="<?= sanitize((string)json_encode($userCardI18n, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"
     hidden>
    <div class="user-hover-card__backdrop" data-user-card-close></div>
    <div class="user-hover-card__panel">
        <div class="user-hover-card__header">
            <div class="user-hover-card__identity">
                <div class="user-hover-card__avatar-wrap">
                    <img alt="" class="user-hover-card__avatar" data-card-avatar hidden />
                    <div class="user-hover-card__avatar-fallback" data-card-avatar-fallback></div>
                </div>
                <div class="user-hover-card__user-info">
                    <div class="user-hover-card__username" id="user-card-name" data-card-username></div>
                    <a href="#" class="user-hover-card__profile-link" data-card-profile-link>
                        <span><?= sanitize((string)__('theme.user_card.view_profile')) ?></span>
                        <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
            <button type="button" class="user-hover-card__close-btn btn btn--ghost btn--icon btn--xs" data-user-card-close aria-label="<?= sanitize((string)__('theme.user_card.close')) ?>" title="<?= sanitize((string)__('theme.user_card.close')) ?>">
                <i class="fa-solid fa-xmark text-xs" aria-hidden="true"></i>
            </button>
        </div>

        <div class="user-hover-card__stats-section" data-card-stats-section hidden>
            <div class="user-hover-card__badges" data-card-badges>
                <div class="user-hover-card__role" data-card-role hidden></div>
                <div class="user-hover-card__title" data-card-title hidden></div>
            </div>
            <div class="user-hover-card__stats grid grid-cols-2 gap-2 my-2 pt-2 border-t text-xs">
                <div class="user-hover-card__stat p-2 rounded-lg flex flex-col">
                    <span class="text-muted text-[11px]"><?= sanitize((string)__('theme.postbit.posts')) ?></span>
                    <span class="font-bold text-sm" data-card-posts>0</span>
                </div>
                <div class="user-hover-card__stat p-2 rounded-lg flex flex-col">
                    <span class="text-muted text-[11px]"><?= sanitize((string)__('theme.postbit.reputation')) ?></span>
                    <span class="font-bold text-sm" data-card-reputation>0</span>
                </div>
                <div class="user-hover-card__stat p-2 rounded-lg flex flex-col col-span-2">
                    <span class="text-muted text-[11px]"><?= sanitize((string)__('theme.postbit.joined')) ?></span>
                    <span class="font-medium text-xs" data-card-joined>-</span>
                </div>
            </div>
        </div>

        <div class="user-hover-card__actions" data-card-actions>
            <?php if ($dmPluginEnabled): ?>
                <button type="button" class="user-hover-card__action-btn" data-card-action="send-dm" data-card-dm-btn hidden>
                    <span class="user-hover-card__action-icon"><i class="fa-regular fa-paper-plane" aria-hidden="true"></i></span>
                    <span class="user-hover-card__action-text"><?= sanitize((string)__('theme.user_card.send_message')) ?></span>
                </button>
            <?php endif; ?>

            <?php if ($socialPluginEnabled): ?>
                <div class="user-hover-card__social-group" data-card-social-group hidden>
                    <div class="user-hover-card__social-loading" data-card-social-loading hidden>
                        <div class="user-hover-card__skeleton-row"></div>
                        <div class="user-hover-card__skeleton-row"></div>
                    </div>
                    <div class="user-hover-card__social-content" data-card-social-content>
                        <button type="button" class="user-hover-card__action-btn" data-card-action="toggle-follow" data-card-follow-btn hidden>
                            <span class="user-hover-card__action-icon"><i class="fa-solid fa-user-plus" data-card-follow-icon aria-hidden="true"></i></span>
                            <span class="user-hover-card__action-text" data-card-follow-label><?= sanitize((string)__('theme.user_card.follow')) ?></span>
                            <span class="user-hover-card__action-spinner" data-card-follow-spinner hidden><i class="fa-solid fa-circle-notch fa-spin text-xs" aria-hidden="true"></i></span>
                        </button>

                        <div class="user-hover-card__friend-wrap" data-card-friend-wrap>
                            <button type="button" class="user-hover-card__action-btn" data-card-action="send-friend-request" data-card-friend-req-btn hidden>
                                <span class="user-hover-card__action-icon"><i class="fa-solid fa-user-plus" aria-hidden="true"></i></span>
                                <span class="user-hover-card__action-text"><?= sanitize((string)__('theme.user_card.add_friend')) ?></span>
                                <span class="user-hover-card__action-spinner" data-card-friend-spinner hidden><i class="fa-solid fa-circle-notch fa-spin text-xs" aria-hidden="true"></i></span>
                            </button>

                            <div class="user-hover-card__status-row" data-card-friend-pending hidden>
                                <span class="user-hover-card__action-icon text-muted"><i class="fa-regular fa-clock" aria-hidden="true"></i></span>
                                <span class="user-hover-card__action-text text-muted"><?= sanitize((string)__('theme.user_card.friend_request_sent')) ?></span>
                            </div>

                            <div class="user-hover-card__incoming-wrap" data-card-friend-incoming hidden>
                                <div class="user-hover-card__incoming-notice">
                                    <i class="fa-solid fa-user-clock mr-1.5" aria-hidden="true"></i>
                                    <span><?= sanitize((string)__('theme.user_card.incoming_request_notice')) ?></span>
                                </div>
                                <div class="user-hover-card__incoming-buttons">
                                    <button type="button" class="user-hover-card__incoming-btn user-hover-card__incoming-btn--accept" data-card-action="accept-friend-request" data-card-friend-accept-btn>
                                        <i class="fa-solid fa-check mr-1" aria-hidden="true"></i>
                                        <span><?= sanitize((string)__('theme.user_card.accept')) ?></span>
                                    </button>
                                    <button type="button" class="user-hover-card__incoming-btn user-hover-card__incoming-btn--reject" data-card-action="reject-friend-request" data-card-friend-reject-btn>
                                        <i class="fa-solid fa-xmark mr-1" aria-hidden="true"></i>
                                        <span><?= sanitize((string)__('theme.user_card.reject')) ?></span>
                                    </button>
                                </div>
                            </div>

                            <div class="user-hover-card__status-row user-hover-card__status-row--friends" data-card-friends-status hidden>
                                <span class="user-hover-card__action-icon user-hover-card__status-icon--success"><i class="fa-solid fa-user-check" aria-hidden="true"></i></span>
                                <span class="user-hover-card__action-text user-hover-card__status-text--success"><?= sanitize((string)__('theme.user_card.are_friends')) ?></span>
                            </div>
                        </div>

                        <div class="user-hover-card__retry-wrap" data-card-social-retry hidden>
                            <button type="button" class="user-hover-card__retry-btn" data-card-action="retry-social">
                                <i class="fa-solid fa-rotate-right mr-1.5" aria-hidden="true"></i>
                                <span><?= sanitize((string)__('theme.user_card.retry')) ?></span>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <div class="user-hover-card__danger-group" data-card-danger-group hidden>
                <div class="user-hover-card__divider" data-card-danger-divider></div>

                <?php if ($socialPluginEnabled): ?>
                    <button type="button" class="user-hover-card__action-btn user-hover-card__action-btn--danger" data-card-action="remove-friend" data-card-remove-friend-btn hidden>
                        <span class="user-hover-card__action-icon"><i class="fa-solid fa-user-xmark" aria-hidden="true"></i></span>
                        <span class="user-hover-card__action-text"><?= sanitize((string)__('theme.user_card.remove_friend')) ?></span>
                    </button>
                <?php endif; ?>

                <?php if ($blockPluginEnabled): ?>
                    <button type="button" class="user-hover-card__action-btn user-hover-card__action-btn--danger" data-card-action="toggle-block" data-card-block-btn hidden>
                        <span class="user-hover-card__action-icon"><i class="fa-solid fa-ban" data-card-block-icon aria-hidden="true"></i></span>
                        <span class="user-hover-card__action-text" data-card-block-label><?= sanitize((string)__('theme.user_card.block')) ?></span>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</dialog>
