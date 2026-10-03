<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()->enqueueMessages();

$conversations = $conversations ?? [];
$activeConversationId = (int)($activeConversationId ?? 0);
$activeConversation = $activeConversation ?? null;
$messages = $messages ?? [];
$targetUserId = (int)($targetUserId ?? 0);
$targetUser = $targetUser ?? null;
$totalUnread = (int)($totalUnread ?? 0);
$currentUserId = (int)($currentUserId ?? 0);
$csrfToken = class_exists(\App\Http\Middlewares\CsrfMiddleware::class)
    ? \App\Http\Middlewares\CsrfMiddleware::getToken()
    : '';

$hasActiveChat = $activeConversation !== null || $targetUser !== null;
$recipientData = $activeConversation['recipient'] ?? ($targetUser ?? []);
$recipientId = (int)($recipientData['id'] ?? 0);
$recipientName = (string)($recipientData['username'] ?? __('admin.common.admin_user'));
$recipientRawAvatar = (string)($recipientData['avatar_url'] ?? ($recipientData['avatar'] ?? ''));
$recipientAvatar = \App\Core\UploadPathConfig::getAvatarUrl($recipientRawAvatar) ?: '/assets/avatars/default.png';
$recipientInitials = mb_strtoupper(mb_substr($recipientName !== '' ? $recipientName : 'U', 0, 2, 'UTF-8'), 'UTF-8');
$profileUrl = $recipientId > 0 && function_exists('route')
    ? route('user.profile', ['username' => $recipientName, 'id' => (string)$recipientId])
    : '#';
?>
<div class="site-container dm-page-wrapper">
    <div id="dm-messenger-app"
         class="dm-container <?= $hasActiveChat ? 'dm-show-chat' : '' ?>"
         data-current-user-id="<?= $currentUserId ?>"
         data-active-cid="<?= $activeConversationId ?>"
         data-recipient-id="<?= $recipientId ?>"
         data-csrf="<?= sanitize($csrfToken) ?>"
         data-endpoint-send="/api/v1/dm/send"
         data-endpoint-conversations="/api/v1/dm/conversations"
         data-endpoint-messages="/api/v1/dm/messages"
         data-endpoint-delete="/api/v1/dm/delete"
         data-endpoint-read="/api/v1/dm/read"
         data-endpoint-typing="/api/v1/dm/typing"
         data-endpoint-seen="/api/v1/dm/seen"
         data-endpoint-stream="/api/v1/realtime/stream/dm_"
         data-endpoint-recipients="/api/v1/dm/recipients"
         data-i18n-delete-confirm="<?= sanitize((string)__('messages.dm_delete_confirm')) ?>"
         data-i18n-deleted="<?= sanitize((string)__('messages.dm_deleted')) ?>"
         data-i18n-typing="<?= sanitize((string)__('messages.dm_typing', ['username' => ':username'])) ?>"
         data-i18n-confirm-yes="<?= sanitize((string)__('admin.common.confirm_yes')) ?>"
         data-i18n-cancel="<?= sanitize((string)__('admin.common.cancel')) ?>"
         data-i18n-new-messages="<?= sanitize((string)__('messages.dm_new_messages')) ?>"
         data-i18n-search-no-results="<?= sanitize((string)__('messages.dm_search_no_results')) ?>"
         data-i18n-send-failed="<?= sanitize((string)__('messages.dm_send_failed')) ?>"
         data-i18n-sending="<?= sanitize((string)__('messages.dm_sending')) ?>"
         data-i18n-error-title="<?= sanitize((string)__('messages.error.title')) ?>">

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
                        $isActive = $cId === $activeConversationId;
                        ?>
                        <a href="?c=<?= $cId ?>"
                           class="dm-conv-item <?= $isActive ? 'is-active' : '' ?> <?= $cUnread > 0 ? 'is-unread' : '' ?>"
                           data-cid="<?= $cId ?>"
                           data-username="<?= sanitize($cUsername) ?>"
                           data-unread="<?= $cUnread ?>"
                           role="listitem">
                            <div class="dm-avatar-wrap user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center" data-user-avatar>
                                <div class="dm-avatar-initials avatar-fallback" data-avatar-fallback aria-hidden="true"><?= sanitize($cInitials) ?></div>
                                <?php if ($cAvatar !== '' && $cAvatar !== '/assets/avatars/default.png'): ?>
                                    <img src="<?= sanitize($cAvatar) ?>" alt="<?= sanitize($cUsername) ?>" class="dm-avatar-img user-avatar-img opacity-0" data-avatar-img width="44" height="44" loading="lazy" />
                                <?php endif; ?>
                                <span class="dm-status-dot is-offline" data-user-status-dot="<?= (int)($cRecipient['id'] ?? 0) ?>"></span>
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
        </aside>

        <section class="dm-chat-area relative" id="dm-chat-area" aria-label="<?= sanitize((string)__('messages.dm_title')) ?>">
            <div class="dm-empty-state <?= $hasActiveChat ? 'hidden' : '' ?>" id="dm-no-chat-selected">
                <div class="dm-empty-icon-wrapper">
                    <div class="dm-empty-icon">
                        <i class="fa-regular fa-paper-plane" aria-hidden="true"></i>
                    </div>
                </div>
                <h2 class="dm-empty-title"><?= sanitize((string)__('messages.dm_title')) ?></h2>
                <p class="dm-empty-desc"><?= sanitize((string)__('messages.dm_select_conversation')) ?></p>
                <button type="button" class="btn btn--primary btn--sm mt-3 inline-flex items-center gap-1.5" data-action="new-chat">
                    <i class="fa-solid fa-pen-to-square text-xs" aria-hidden="true"></i>
                    <span><?= sanitize((string)__('messages.dm_new_conversation')) ?></span>
                </button>
            </div>

            <div id="dm-new-chat-view" class="dm-new-chat-view hidden" role="region" aria-label="<?= sanitize((string)__('messages.dm_new_conversation')) ?>">
                <div class="dm-new-chat-header flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2">
                        <button type="button" id="dm-new-chat-back-btn" class="dm-back-btn" aria-label="<?= sanitize((string)__('messages.dm_back_to_list')) ?>">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                        </button>
                        <h2 class="dm-new-chat-title text-base font-bold text-color-text"><?= sanitize((string)__('messages.dm_new_conversation')) ?></h2>
                    </div>
                </div>

                <div class="dm-recipient-search-wrap">
                    <i class="fa-solid fa-magnifying-glass dm-search-icon" aria-hidden="true"></i>
                    <input type="text"
                           id="dm-recipient-search-input"
                           class="dm-recipient-search-input"
                           placeholder="<?= sanitize((string)__('messages.dm_search_recipients')) ?>"
                           autocomplete="off" />
                    <div id="dm-recipient-results" class="dm-recipient-results hidden" role="listbox"></div>
                </div>

                <div id="dm-selected-recipient-card" class="dm-selected-recipient-card hidden">
                    <div class="dm-selected-recipient-info">
                        <div class="dm-avatar-wrap user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center dm-avatar-wrap--sm" id="dm-selected-recipient-avatar" data-user-avatar>
                            <div class="dm-avatar-initials avatar-fallback text-xs" id="dm-selected-recipient-initials" data-avatar-fallback aria-hidden="true"><?= 'U' ?></div>
                            <img id="dm-selected-recipient-img" src="" alt="" class="dm-avatar-img user-avatar-img opacity-0 hidden" data-avatar-img width="28" height="28" />
                        </div>
                        <div class="dm-selected-recipient-meta">
                            <strong id="dm-selected-recipient-name"></strong>
                            <span class="text-xs text-muted"><?= sanitize((string)__('messages.dm_type_message')) ?></span>
                        </div>
                    </div>
                    <button type="button" id="dm-remove-recipient-btn" class="btn btn--ghost btn--xs" aria-label="<?= sanitize((string)__('admin.common.cancel')) ?>">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <div id="dm-active-chat-wrapper" class="dm-active-chat-wrapper flex flex-col flex-1 h-full min-h-0 <?= $hasActiveChat ? '' : 'hidden' ?>">
                <header class="dm-chat-header" id="dm-chat-header">
                    <div class="dm-chat-header-user">
                        <button type="button" id="dm-back-btn" class="dm-back-btn" aria-label="<?= sanitize((string)__('messages.dm_back_to_list')) ?>">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                        </button>
                        <div class="dm-avatar-wrap user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center" id="dm-header-avatar-wrap" data-user-avatar>
                            <div class="dm-avatar-initials avatar-fallback" id="dm-header-avatar-initials" data-avatar-fallback aria-hidden="true"><?= sanitize($recipientInitials) ?></div>
                            <?php if ($recipientAvatar !== '' && $recipientAvatar !== '/assets/avatars/default.png'): ?>
                                <img id="dm-header-avatar-img" src="<?= sanitize($recipientAvatar) ?>" alt="<?= sanitize($recipientName) ?>" class="dm-avatar-img user-avatar-img opacity-0" data-avatar-img width="40" height="40" />
                            <?php endif; ?>
                            <span class="dm-status-dot is-offline" id="dm-active-status-dot"></span>
                        </div>
                        <div class="dm-chat-user-details">
                            <h2 class="dm-chat-user-name" id="dm-header-user-name"><?= sanitize($recipientName) ?></h2>
                            <div id="dm-typing-indicator" class="dm-typing-indicator hidden">
                                <span class="dm-typing-dots"><span></span><span></span><span></span></span>
                                <span id="dm-typing-text"><?= sanitize((string)__('messages.dm_typing', ['username' => $recipientName])) ?></span>
                            </div>
                            <span id="dm-user-status-text" class="dm-chat-user-status is-offline"><?= sanitize((string)__('messages.dm_offline')) ?></span>
                        </div>
                    </div>
                    <div class="dm-chat-header-actions" id="dm-header-actions">
                        <a href="<?= sanitize($profileUrl) ?>"
                           id="dm-header-profile-link"
                           class="btn btn--ghost btn--sm btn--icon <?= $recipientId > 0 ? '' : 'hidden' ?>"
                           title="<?= sanitize((string)__('messages.dm_view_profile')) ?>"
                           aria-label="<?= sanitize((string)__('messages.dm_view_profile')) ?>"
                           target="_blank"
                           rel="noopener">
                            <i class="fa-solid fa-arrow-up-right-from-square text-xs" aria-hidden="true"></i>
                        </a>
                    </div>
                </header>

                <div id="dm-messages-container" class="dm-messages-container relative flex-1 min-h-0" role="log" aria-live="polite">
                    <div id="dm-messages-skeleton" class="dm-skeleton-list hidden" aria-hidden="true">
                        <?php for ($k = 0; $k < 4; $k++): ?>
                            <div class="dm-skeleton-item">
                                <div class="dm-skeleton-lines">
                                    <div class="dm-skeleton-line w-half"></div>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>

                    <?php foreach ($messages as $msg): ?>
                        <?php
                        $mId = (int)($msg['id'] ?? 0);
                        $isMine = !empty($msg['is_mine']);
                        $isDeleted = !empty($msg['is_deleted']);
                        $mBody = (string)($msg['body'] ?? '');
                        $mStatus = (string)($msg['status'] ?? ($msg['is_read'] ? 'read' : 'delivered'));
                        $mTime = substr((string)($msg['created_at'] ?? ''), 11, 5);
                        ?>
                        <div class="dm-msg-row <?= $isMine ? 'is-mine' : 'is-other' ?>" data-msg-id="<?= $mId ?>">
                            <?php if (!$isMine): ?>
                                <div class="dm-avatar-wrap dm-avatar-wrap--sm user-avatar-wrap relative overflow-hidden inline-flex items-center justify-center" data-user-avatar>
                                    <div class="dm-avatar-initials avatar-fallback text-xs" data-avatar-fallback aria-hidden="true"><?= sanitize($recipientInitials) ?></div>
                                    <?php if ($recipientAvatar !== '' && $recipientAvatar !== '/assets/avatars/default.png'): ?>
                                        <img src="<?= sanitize($recipientAvatar) ?>" alt="<?= sanitize($recipientName) ?>" class="dm-avatar-img user-avatar-img opacity-0" data-avatar-img width="28" height="28" loading="lazy" />
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <div class="dm-msg-wrapper">
                                <div class="dm-bubble-group">
                                    <?php if ($isMine && !$isDeleted): ?>
                                        <button type="button"
                                                class="dm-delete-btn"
                                                data-id="<?= $mId ?>"
                                                aria-label="<?= sanitize((string)__('admin.common.delete')) ?>">
                                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                        </button>
                                    <?php endif; ?>

                                    <div class="dm-msg-bubble <?= $isDeleted ? 'is-deleted' : '' ?>">
                                        <?= sanitize($mBody) ?>
                                    </div>
                                </div>

                                <div class="dm-msg-footer">
                                    <time datetime="<?= sanitize((string)($msg['created_at'] ?? '')) ?>"><?= sanitize($mTime) ?></time>
                                    <?php if ($isMine && !$isDeleted): ?>
                                        <span class="dm-status-indicator" data-status="<?= $mStatus ?>">
                                            <?php if ($mStatus === 'read'): ?>
                                                <i class="fa-solid fa-check-double dm-check-icon is-read" aria-hidden="true"></i>
                                            <?php elseif ($mStatus === 'delivered'): ?>
                                                <i class="fa-solid fa-check-double dm-check-icon" aria-hidden="true"></i>
                                            <?php else: ?>
                                                <i class="fa-solid fa-check dm-check-icon" aria-hidden="true"></i>
                                            <?php endif; ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <button type="button" id="dm-scroll-bottom-btn" class="dm-scroll-bottom-btn hidden" aria-label="<?= sanitize((string)__('messages.dm_new_messages')) ?>">
                    <i class="fa-solid fa-arrow-down text-xs" aria-hidden="true"></i>
                    <span class="dm-scroll-bottom-text"><?= sanitize((string)__('messages.dm_new_messages')) ?></span>
                    <span id="dm-scroll-bottom-badge" class="badge badge--primary text-xs hidden">0</span>
                </button>

                <footer class="dm-composer">
                    <form id="dm-composer-form" class="dm-composer-form" autocomplete="off">
                        <input type="hidden" name="conversation_id" id="dm-composer-cid" value="<?= $activeConversationId ?>" />
                        <input type="hidden" name="recipient_id" id="dm-composer-recipient-id" value="<?= $recipientId ?>" />
                        <textarea id="dm-composer-input"
                                  class="dm-composer-input dm-composer-textarea"
                                  placeholder="<?= sanitize((string)__('messages.dm_type_message')) ?>"
                                  maxlength="2000"
                                  rows="1"
                                  required
                                  autocomplete="off"></textarea>
                        <button type="submit" id="dm-composer-send-btn" class="dm-composer-send-btn">
                            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                            <span><?= sanitize((string)__('messages.dm_send')) ?></span>
                        </button>
                    </form>
                </footer>
            </div>
        </section>
    </div>
</div>

<script type="module" src="/themes/default/assets/js/pages/messages.js"></script>
