<?php

declare(strict_types=1);

$hasActiveChat = !empty($hasActiveChat);
$activeConversationId = (int)($activeConversationId ?? 0);
$recipientId = (int)($recipientId ?? 0);
$recipientName = (string)($recipientName ?? '');
$recipientAvatar = (string)($recipientAvatar ?? '');
$recipientInitials = (string)($recipientInitials ?? 'U');
$profileUrl = (string)($profileUrl ?? '#');
$messages = (array)($messages ?? []);
?>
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
                    <div class="dm-avatar-initials avatar-fallback text-xs" id="dm-selected-recipient-initials" data-avatar-fallback aria-hidden="true"><?= sanitize($recipientInitials !== '' ? $recipientInitials : 'U') ?></div>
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
