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

        <?php
        load_partial('messages/partials/sidebar', [
            'conversations' => $conversations,
            'activeConversationId' => $activeConversationId,
            'targetUser' => $targetUser,
            'totalUnread' => $totalUnread,
            'recipientId' => $recipientId,
            'recipientName' => $recipientName,
            'recipientAvatar' => $recipientAvatar,
            'recipientInitials' => $recipientInitials,
        ]);
        ?>

        <?php
        load_partial('messages/partials/chat-area', [
            'hasActiveChat' => $hasActiveChat,
            'activeConversationId' => $activeConversationId,
            'recipientId' => $recipientId,
            'recipientName' => $recipientName,
            'recipientAvatar' => $recipientAvatar,
            'recipientInitials' => $recipientInitials,
            'profileUrl' => $profileUrl,
            'messages' => $messages,
        ]);
        ?>
    </div>
</div>

<script type="module" src="/themes/default/assets/js/pages/messages.js"></script>
