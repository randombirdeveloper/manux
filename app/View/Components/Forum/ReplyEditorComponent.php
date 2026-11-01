<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;

final class ReplyEditorComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'reply-editor';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'reply';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => '',
            'placeholder' => '',
            'button_text' => '',
            'show_preview' => true,
            'show_attachments' => true,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'placeholder' => 'text',
            'button_text' => 'text',
            'show_preview' => 'boolean',
            'show_attachments' => 'boolean',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $thread = $slots['thread'] ?? (isset($slots['threadId']) ? (object)['id' => (int)$slots['threadId']] : null);
        if ($thread === null && empty($slots['replyAvailability'])) {
            return '';
        }
        if ($thread === null) {
            $thread = (object)['id' => 0];
        }

        $p = $this->mergeProps($props);
        $showPreview = !empty($p['show_preview']);
        $showAttachments = !empty($p['show_attachments']);

        $tId = is_object($thread) ? (int)($thread->id ?? 0) : (int)($thread['id'] ?? 0);
        $isLocked = !empty(is_object($thread) ? ($thread->is_locked ?? false) : ($thread['is_locked'] ?? false));
        $currentUserId = current_user_id() ?? 0;
        $replyAvail = $slots['replyAvailability'] ?? [];

        $threadUrl = (string)($slots['threadUrl'] ?? (function_exists('thread_url') ? thread_url($thread) : route('threads.show', ['id' => $tId])));
        $loginUrl = (string)($replyAvail['login_url'] ?? (route('login') . '?return_to=' . urlencode($threadUrl . '#reply-editor')));
        $registerUrl = route('register');

        $status = $replyAvail['status'] ?? ($isLocked ? 'locked' : ($currentUserId <= 0 ? \App\Domain\Enums\RouteAuthScheme::GUEST->value : 'authorized'));

        if ($status === 'locked' || $isLocked) {
            $alert = new \App\View\Components\AlertComponent();
            return $this->renderView('theme.default.block.forum.reply_editor', [
                'is_locked_alert' => true,
                'alert_wrapper_html' => $alert->render([
                    'variant' => 'warning',
                    'icon' => 'fa-solid fa-lock',
                    'title' => (string)__('theme.thread_locked_title'),
                    'message' => (string)__('threads.locked_reply_closed'),
                    'class' => 'w-full',
                    'motion' => true,
                ]),
            ]);
        }

        if ($status === \App\Domain\Enums\RouteAuthScheme::GUEST->value) {
            $alert = new \App\View\Components\AlertComponent();
            return $this->renderView('theme.default.block.forum.reply_editor', [
                'is_locked_alert' => false,
                'alert_wrapper_html' => $alert->render([
                    'type' => 'info',
                    'icon' => 'fa-solid fa-user-lock',
                    'title' => (string)__('threads.guest_reply_notice'),
                    'message' => (string)__('threads.guest_reply_desc'),
                    'actions' => [
                        ['label' => (string)__('auth.login_title'), 'url' => $loginUrl, 'class' => 'btn btn--sm btn--primary'],
                        ['label' => (string)__('auth.register_title'), 'url' => $registerUrl, 'class' => 'btn btn--sm btn--outline'],
                    ],
                    'motion' => true,
                ]),
            ]);
        }

        if ($status === 'unauthorized') {
            $reason = (string)($replyAvail['reason'] ?? __('threads.reply_not_authorized'));
            $alert = new \App\View\Components\AlertComponent();
            return $this->renderView('theme.default.block.forum.reply_editor', [
                'is_locked_alert' => false,
                'alert_wrapper_html' => $alert->render([
                    'type' => 'neutral',
                    'icon' => 'fa-solid fa-shield-halved',
                    'title' => (string)__('threads.reply_not_authorized'),
                    'message' => $reason,
                    'compact' => true,
                    'motion' => false,
                ]),
            ]);
        }

        $replyAction = route('posts.store', ['threadId' => $tId]);
        $replyLabel = !empty($p['title']) ? (string)$p['title'] : (string)__('messages.leave_reply');
        $submitLabel = !empty($p['button_text']) ? (string)$p['button_text'] : $replyLabel;
        $placeholder = !empty($p['placeholder']) ? (string)$p['placeholder'] : (string)__('messages.write_your_reply');

        $csrfField = function_exists('csrf_field') ? csrf_field() : '';
        if ($csrfField === '' && function_exists('csrf_token')) {
            $token = csrf_token();
            $csrfField = "<input type='hidden' name='_token' value='" . sanitize($token) . "' />";
        }

        $isGuestAllowed = $status === 'guest_allowed';
        $storedNickname = '';
        $nickNoticeCard = '';
        if ($isGuestAllowed) {
            $guestService = new \App\Auth\GuestIdentityService();
            $storedNickname = (string)($guestService->getStoredNickname() ?? '');
            $nickNoticeCard = render_status_card([
                'variant' => 'info',
                'icon' => 'fa-solid fa-id-card',
                'title' => (string)__('threads.guest_posting_notice'),
                'compact' => true,
                'minimal' => true,
                'motion' => false,
                'dismissible' => true,
                'class' => 'mt-1.5',
            ]);
        }

        $userAvatarHtml = '';
        if ($currentUserId > 0 && function_exists('render_partial')) {
            $currentUsername = (string)($_SESSION['username'] ?? '');
            $currentAvatar = (string)($_SESSION['avatar_path'] ?? $_SESSION['avatar'] ?? '');
            if (($currentUsername === '' || $currentAvatar === '') && function_exists('app') && app()->has(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class)) {
                try {
                    $uObj = app(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class)->find($currentUserId);
                    if (is_object($uObj)) {
                        $currentUsername = $currentUsername !== '' ? $currentUsername : (string)($uObj->username ?? '');
                        $currentAvatar = $currentAvatar !== '' ? $currentAvatar : (string)($uObj->avatar_path ?? $uObj->avatar ?? '');
                    }
                } catch (\Throwable) {
                    $uObj = null;
                }
            }
            $userAvatarHtml = render_partial('avatar', [
                'userId' => $currentUserId,
                'username' => $currentUsername,
                'avatarUrl' => $currentAvatar,
                'size' => 28,
                'loading' => 'eager',
                'class' => 'rounded-lg',
            ]);
        }

        $richEditorHtml = (new RichEditorComponent())->render([
            'name' => 'content',
            'id' => 'thread-reply-editor',
            'textarea_id' => 'thread-reply-textarea',
            'placeholder' => $placeholder,
            'min_height' => '160px',
            'show_preview' => $showPreview,
            'lazy' => true,
        ]);

        return $this->renderView('theme.default.block.forum.reply_editor', [
            'alert_wrapper_html' => '',
            'is_locked_alert' => false,
            'user_avatar_html' => $userAvatarHtml,
            'reply_label' => $replyLabel,
            'reply_action' => $replyAction,
            'is_guest_allowed' => $isGuestAllowed,
            'submitting_label' => (string)__('threads.submitting'),
            'empty_reply_msg' => (string)__('threads.reply_empty_warning'),
            'reply_failed_msg' => (string)__('threads.reply_failed'),
            'locked_title' => (string)__('theme.thread_locked_title'),
            'locked_writing_msg' => (string)__('threads.locked_while_writing'),
            'locked_writing_short' => (string)__('threads.locked_while_writing_short'),
            'locked_confirm_text' => (string)__('admin.common.ok'),
            'reply_error_msg' => (string)__('threads.reply_error'),
            'conn_error_msg' => (string)__('threads.connection_error'),
            'csrf_field' => $csrfField,
            'thread_id' => $tId,
            'nick_label' => (string)__('auth.guest_nickname_label'),
            'required_field_text' => (string)__('errors.required_field'),
            'stored_nickname' => $storedNickname,
            'nick_placeholder' => (string)__('auth.guest_nickname_placeholder'),
            'nick_notice_card' => $nickNoticeCard,
            'rich_editor_html' => $richEditorHtml,
            'show_attachments' => $showAttachments && !$isGuestAllowed,
            'attach_text' => (string)__('admin.common.upload'),
            'submit_label' => $submitLabel,
        ]);
    }
}
