<?php

declare(strict_types=1);

$conversations = (array)($conversations ?? []);
$activeConversationId = (int)($activeConversationId ?? 0);
$targetUser = $targetUser ?? null;
$totalUnread = (int)($totalUnread ?? 0);
$recipientId = (int)($recipientId ?? 0);
$recipientName = (string)($recipientName ?? '');
$recipientAvatar = (string)($recipientAvatar ?? '');
$recipientInitials = (string)($recipientInitials ?? 'U');
?>
<aside class="dm-sidebar" aria-label="<?= sanitize((string)__('messages.dm_conversations')) ?>">
    <div class="dm-sidebar-header">
        <div class="dm-sidebar-title-row">
            <h1 class="dm-sidebar-title">
                <span class="dm-sidebar-title-icon-card">
                    <i class="fa-regular fa-comments text-primary"></i>
                </span>
                <span><?= sanitize((string)__('messages.dm_conversations')) ?></span>
            </h1>
            <div class="dm-sidebar-actions flex items-center gap-2">
                <?php if ($totalUnread > 0): ?>
                    <span id="dm-total-unread-badge" class="badge badge--primary text-xs"><?= $totalUnread ?></span>
                <?php else: ?>
                    <span id="dm-total-unread-badge" class="badge badge--primary text-xs hidden">0</span>
                <?php endif; ?>
                <button type="button" id="dm-new-chat-btn" class="btn btn--sm btn--primary inline-flex items-center gap-1.5" data-action="new-chat" title="<?= sanitize((string)__('messages.dm_new_conversation')) ?>" aria-label="<?= sanitize((string)__('messages.dm_new_conversation')) ?>">
                    <i class="fa-solid fa-pen-to-square text-xs" aria-hidden="true"></i>
                    <span class="hidden sm:inline"><?= sanitize((string)__('messages.dm_new_conversation')) ?></span>
                </button>
            </div>
        </div>
        <div class="dm-search-wrap">
            <i class="fa-solid fa-magnifying-glass dm-search-icon" aria-hidden="true"></i>
            <input type="search"
                   id="dm-search-input"
                   class="dm-search-input"
                   placeholder="<?= sanitize((string)__('messages.dm_search_placeholder')) ?>"
                   autocomplete="off" />
        </div>
        <div class="dm-tabs-nav" role="tablist" aria-label="<?= sanitize((string)__('messages.dm_conversations')) ?>">
            <button type="button" class="dm-tab-btn is-active" data-tab="all" role="tab" aria-selected="true">
                <span><?= sanitize((string)__('messages.dm_tab_all')) ?></span>
            </button>
            <button type="button" class="dm-tab-btn" data-tab="unread" role="tab" aria-selected="false">
                <span><?= sanitize((string)__('messages.dm_tab_unread')) ?></span>
                <?php if ($totalUnread > 0): ?>
                    <span class="dm-tab-count" id="dm-tab-unread-count"><?= $totalUnread ?></span>
                <?php else: ?>
                    <span class="dm-tab-count hidden" id="dm-tab-unread-count">0</span>
                <?php endif; ?>
            </button>
            <button type="button" class="dm-tab-btn" data-tab="new" role="tab" aria-selected="false" data-action="new-chat">
                <i class="fa-solid fa-plus text-xs" aria-hidden="true"></i>
                <span><?= sanitize((string)__('messages.dm_tab_new')) ?></span>
            </button>
        </div>
    </div>

    <div id="dm-conv-skeleton" class="dm-skeleton-list hidden" aria-hidden="true">
        <?php for ($i = 0; $i < 5; $i++): ?>
            <div class="dm-skeleton-item">
                <div class="dm-skeleton-avatar"></div>
                <div class="dm-skeleton-lines">
                    <div class="dm-skeleton-line w-half"></div>
                    <div class="dm-skeleton-line w-three-quarters"></div>
                </div>
            </div>
        <?php endfor; ?>
    </div>

    <div id="dm-conversations-list" class="dm-conversations-scroll" role="list">
        <?php if (empty($conversations) && $targetUser === null): ?>
            <div class="dm-empty-state py-8">
                <div class="dm-empty-icon dm-empty-icon--sm">
                    <i class="fa-regular fa-comments text-lg" aria-hidden="true"></i>
                </div>
                <p class="dm-empty-desc"><?= sanitize((string)__('messages.dm_no_conversations')) ?></p>
                <button type="button" class="btn btn--primary btn--sm mt-3 inline-flex items-center gap-1.5" data-action="new-chat">
                    <i class="fa-solid fa-pen-to-square text-xs" aria-hidden="true"></i>
                    <span><?= sanitize((string)__('messages.dm_new_conversation')) ?></span>
                </button>
            </div>
        <?php else: ?>
            <?php if ($targetUser !== null && $activeConversationId <= 0): ?>
                <a href="?user=<?= $recipientId ?>"
                   class="dm-conv-item is-active"
                   data-cid="0"
                   data-username="<?= sanitize($recipientName) ?>"
                   role="listitem">
                    <div class="dm-avatar-wrap user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center" data-user-avatar>
                        <div class="dm-avatar-initials avatar-fallback" data-avatar-fallback aria-hidden="true"><?= sanitize($recipientInitials) ?></div>
                        <?php if ($recipientAvatar !== '' && $recipientAvatar !== '/assets/avatars/default.png'): ?>
                            <img src="<?= sanitize($recipientAvatar) ?>" alt="<?= sanitize($recipientName) ?>" class="dm-avatar-img user-avatar-img opacity-0" data-avatar-img width="44" height="44" loading="lazy" />
                        <?php endif; ?>
                        <span class="dm-status-dot is-offline"></span>
                    </div>
                    <div class="dm-conv-body">
                        <div class="dm-conv-top">
                            <span class="dm-conv-username"><?= sanitize($recipientName) ?></span>
                        </div>
                        <div class="dm-conv-bottom">
                            <p class="dm-conv-snippet italic text-xs"><?= sanitize((string)__('messages.dm_type_message')) ?></p>
                        </div>
                    </div>
                </a>
            <?php endif; ?>

            <?php foreach ($conversations as $conv): ?>
                <?php
                $cId = (int)$conv['id'];
                $cRecipient = (array)($conv['recipient'] ?? []);
                $cUsername = (string)($cRecipient['username'] ?? __('admin.common.admin_user'));
                $cRawAvatar = (string)($cRecipient['avatar_url'] ?? ($cRecipient['avatar'] ?? ''));
                $cAvatar = \App\Core\UploadPathConfig::getAvatarUrl($cRawAvatar) ?: '/assets/avatars/default.png';
                $cInitials = mb_strtoupper(mb_substr($cUsername !== '' ? $cUsername : 'U', 0, 2, 'UTF-8'), 'UTF-8');
                $cUnread = (int)($conv['unread_count'] ?? 0);
                $cLastMsg = (string)($conv['last_message'] ?? '');
                $cTime = function_exists('format_localized_date')
                    ? format_localized_date((string)($conv['updated_at'] ?? ''))
                    : substr((string)($conv['updated_at'] ?? ''), 11, 5);
                $cRecipientId = (int)($cRecipient['id'] ?? 0);
                $cProfileUrl = $cRecipientId > 0 && function_exists('route')
                    ? route('user.profile', ['username' => $cUsername, 'id' => (string)$cRecipientId])
                    : '#';
                $isActive = $cId === $activeConversationId;
                ?>
                <a href="?c=<?= $cId ?>"
                   class="dm-conv-item <?= $isActive ? 'is-active' : '' ?> <?= $cUnread > 0 ? 'is-unread' : '' ?>"
                   data-cid="<?= $cId ?>"
                   data-username="<?= sanitize($cUsername) ?>"
                   data-unread="<?= $cUnread ?>"
                   data-avatar="<?= sanitize($cAvatar) ?>"
                   data-initials="<?= sanitize($cInitials) ?>"
                   data-user-id="<?= $cRecipientId ?>"
                   data-profile-url="<?= sanitize($cProfileUrl) ?>"
                   role="listitem">
                    <div class="dm-avatar-wrap user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center" data-user-avatar>
                        <div class="dm-avatar-initials avatar-fallback" data-avatar-fallback aria-hidden="true"><?= sanitize($cInitials) ?></div>
                        <?php if ($cAvatar !== '' && $cAvatar !== '/assets/avatars/default.png'): ?>
                            <img src="<?= sanitize($cAvatar) ?>" alt="<?= sanitize($cUsername) ?>" class="dm-avatar-img user-avatar-img opacity-0" data-avatar-img width="44" height="44" loading="lazy" />
                        <?php endif; ?>
                        <span class="dm-status-dot is-offline" data-user-status-dot="<?= $cRecipientId ?>"></span>
                    </div>
                    <div class="dm-conv-body">
                        <div class="dm-conv-top">
                            <span class="dm-conv-username"><?= sanitize($cUsername) ?></span>
                            <span class="dm-conv-time"><?= sanitize($cTime) ?></span>
                        </div>
                        <div class="dm-conv-bottom">
                            <p class="dm-conv-snippet"><?= sanitize($cLastMsg) ?></p>
                            <?php if ($cUnread > 0): ?>
                                <span class="dm-unread-badge"><?= $cUnread ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <button type="button" id="dm-fab-new-chat" class="dm-fab-new-chat" data-action="new-chat" aria-label="<?= sanitize((string)__('messages.dm_new_conversation')) ?>" title="<?= sanitize((string)__('messages.dm_new_conversation')) ?>">
        <i class="fa-solid fa-comment-dots" aria-hidden="true"></i>
    </button>
</aside>
