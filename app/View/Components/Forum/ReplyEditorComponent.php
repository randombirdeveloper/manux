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
            $lockedMsg = (string)__('threads.locked_reply_closed');
            $lockedTitle = (string)__('theme.thread_locked_title');
            $alert = new \App\View\Components\AlertComponent();
            return "<div id='reply-editor' class='reply-editor-wrapper thread-locked-notice mb-6 w-full'>" . $alert->render([
                'variant' => 'warning',
                'icon' => 'fa-solid fa-lock',
                'title' => $lockedTitle,
                'message' => $lockedMsg,
                'class' => 'w-full',
                'motion' => true,
            ]) . "</div>";
        }

        if ($status === \App\Domain\Enums\RouteAuthScheme::GUEST->value) {
            $alert = new \App\View\Components\AlertComponent();
            return "<div id='reply-editor' class='reply-editor-wrapper mb-6 w-full'>" . $alert->render([
                'type' => 'info',
                'icon' => 'fa-solid fa-user-lock',
                'title' => (string)__('threads.guest_reply_notice'),
                'message' => (string)__('threads.guest_reply_desc'),
                'actions' => [
                    ['label' => (string)__('auth.login_title'), 'url' => $loginUrl, 'class' => 'btn btn--sm btn--primary'],
                    ['label' => (string)__('auth.register_title'), 'url' => $registerUrl, 'class' => 'btn btn--sm btn--outline'],
                ],
                'motion' => true,
            ]) . "</div>";
        }

        if ($status === 'unauthorized') {
            $reason = (string)($replyAvail['reason'] ?? __('threads.reply_not_authorized'));
            $alert = new \App\View\Components\AlertComponent();
            return "<div id='reply-editor' class='reply-editor-wrapper mb-6 w-full'>" . $alert->render([
                'type' => 'neutral',
                'icon' => 'fa-solid fa-shield-halved',
                'title' => (string)__('threads.reply_not_authorized'),
                'message' => $reason,
                'compact' => true,
                'motion' => false,
            ]) . "</div>";
        }

        $replyAction = route('posts.store', ['threadId' => $tId]);
        $replyLabel = !empty($p['title']) ? $this->sanitize((string)$p['title']) : (string)__('messages.leave_reply');
        $submitLabel = !empty($p['button_text']) ? $this->sanitize((string)$p['button_text']) : $replyLabel;
        $placeholder = !empty($p['placeholder']) ? $this->sanitize((string)$p['placeholder']) : (string)__('messages.write_your_reply');

        $csrfField = function_exists('csrf_field') ? csrf_field() : '';
        if ($csrfField === '' && function_exists('csrf_token')) {
            $token = csrf_token();
            $csrfField = "<input type='hidden' name='_token' value='" . sanitize($token) . "' />";
        }

        $attachmentsHtml = '';
        if ($showAttachments) {
            $attachText = (string)__('admin.common.upload');
            $attachmentsHtml = "<label for='reply-attachments-input' class='btn btn--outline btn--sm text-xs cursor-pointer inline-flex items-center gap-1.5' id='reply-attach-trigger'>
                <i class='fa-solid fa-paperclip text-xs text-primary'></i>
                <span>{$attachText}</span>
                <input type='file' id='reply-attachments-input' name='attachments[]' multiple class='hidden' />
            </label>
            <span id='reply-attachments-names' class='text-xs text-muted truncate max-w-xs'></span>";
        }

        $submittingLabel = sanitize((string)__('threads.submitting'));
        $emptyReplyMsg = sanitize((string)__('threads.reply_empty_warning'));
        $replyFailedMsg = sanitize((string)__('threads.reply_failed'));
        $lockedTitle = sanitize((string)__('theme.thread_locked_title'));
        $lockedWritingMsg = sanitize((string)__('threads.locked_while_writing'));
        $lockedWritingShort = sanitize((string)__('threads.locked_while_writing_short'));
        $lockedConfirmText = sanitize((string)__('admin.common.ok'));
        $replyErrorMsg = sanitize((string)__('threads.reply_error'));
        $connErrorMsg = sanitize((string)__('threads.connection_error'));

        $guestNicknameField = '';
        if ($status === 'guest_allowed') {
            $guestService = new \App\Auth\GuestIdentityService();
            $storedNickname = sanitize($guestService->getStoredNickname() ?? '');
            $nickLabel = sanitize((string)__('auth.guest_nickname_label'));
            $nickPlaceholder = sanitize((string)__('auth.guest_nickname_placeholder'));
            $requiredFieldText = sanitize((string)__('errors.required_field'));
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
            $guestNicknameField = "<div class='form-group w-full mb-3'>
               <label for='guest_nickname' class='block text-xs font-medium text-muted mb-1'>{$nickLabel} <span class='text-danger required-tooltip' aria-hidden='true' data-tooltip='{$requiredFieldText}' title='{$requiredFieldText}'>*</span></label>
                <div class='input-icon-wrapper'>
                    <i class='fa-solid fa-user-pen input-icon-lead'></i>
                   <input type='text' id='guest_nickname' name='guest_nickname' value='{$storedNickname}' placeholder='{$nickPlaceholder}' required aria-required='true' minlength='3' maxlength='30' class='form-input input-with-icon w-full' />
                </div>
                {$nickNoticeCard}
            </div>";
        }

        $userAvatarHtml = '';
        if ($currentUserId > 0 && function_exists('load_partial')) {
            ob_start();
            load_partial('avatar', [
                'userId' => $currentUserId,
                'size' => 28,
                'loading' => 'eager',
                'class' => 'rounded-lg',
            ]);
            $userAvatarHtml = (string)ob_get_clean();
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

        return "<div class='thread-reply-card card p-6 mb-6 w-full' id='reply-editor'>
            <div class='thread-reply-card__header flex flex-row items-center justify-between pb-4 mb-5 border-b gap-3'>
                <div class='thread-reply-card__title-wrap flex flex-row items-center gap-3'>
                    " . ($userAvatarHtml !== '' ? $userAvatarHtml : "<div class='category-card__icon category-card__icon--sm text-sm flex-shrink-0'><i class='fa-solid fa-reply'></i></div>") . "
                    <h3 class='thread-reply-card__title page-title text-base font-bold m-0 leading-none whitespace-nowrap'>{$replyLabel}</h3>
                </div>
            </div>
            <form action='{$replyAction}' method='POST' enctype='multipart/form-data' class='reply-card__form flex flex-col gap-4' data-validate='true' id='reply-form' novalidate" . ($status === 'guest_allowed' ? " data-require-guest-nickname='true'" : '') . "
                data-submitting-label='{$submittingLabel}'
                data-swal-empty-reply='{$emptyReplyMsg}'
                data-swal-reply-failed='{$replyFailedMsg}'
                data-swal-thread-locked-title='{$lockedTitle}'
                data-swal-thread-locked-msg='{$lockedWritingMsg}'
                data-swal-thread-locked-short='{$lockedWritingShort}'
                data-swal-thread-locked-confirm='{$lockedConfirmText}'
                data-swal-reply-error='{$replyErrorMsg}'
                data-swal-connection-error='{$connErrorMsg}'>
                {$csrfField}
                <input type='hidden' name='thread_id' value='{$tId}' />
                {$guestNicknameField}
                <div id='reply-form-status-container' class='w-full'></div>
                <div class='reply-composer-wrapper w-full'>
                    {$richEditorHtml}
                </div>
                <div class='reply-composer-actions flex items-center justify-between gap-4 mt-4 pt-1 flex-wrap'>
                    <div class='reply-composer-actions__left flex items-center gap-2.5 flex-wrap'>
                        {$attachmentsHtml}
                    </div>
                    <button type='submit' class='btn btn--primary inline-flex items-center gap-2 px-5 py-2.5 rounded-xl font-semibold' id='reply-submit-btn' data-submitting-label='{$submittingLabel}'>
                        <i class='fa-solid fa-paper-plane text-xs'></i>
                        <span>{$submitLabel}</span>
                    </button>
                </div>
            </form>
        </div>";
    }
}
