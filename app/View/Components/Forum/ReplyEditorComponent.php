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
            'show_preview' => true,
            'show_attachments' => true,
        ];
    }

    public function getEditableProps(): array
    {
        return [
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

        $status = $replyAvail['status'] ?? ($isLocked ? 'locked' : ($currentUserId <= 0 ? 'guest' : 'authorized'));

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

        if ($status === 'guest') {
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
        $replyLabel = (string)__('messages.leave_reply');
        $placeholder = (string)__('messages.write_your_reply');

        $csrfField = function_exists('csrf_field') ? csrf_field() : '';
        if ($csrfField === '' && function_exists('csrf_token')) {
            $token = csrf_token();
            $csrfField = "<input type='hidden' name='_token' value='" . sanitize($token) . "' />";
        }

        $previewBtnHtml = '';
        if ($showPreview) {
            $previewText = (string)__('editor.preview');
            $previewBtnHtml = "<button type='button' class='btn btn--ghost btn--sm text-xs inline-flex items-center gap-1.5' data-action='toggle-reply-preview'>
                <i class='fa-solid fa-eye text-[11px]'></i>
                <span>{$previewText}</span>
            </button>";
        }

        $attachmentsHtml = '';
        if ($showAttachments) {
            $attachText = (string)__('admin.common.upload');
            $attachmentsHtml = "<label for='reply-attachments-input' class='btn btn--ghost btn--sm text-xs cursor-pointer inline-flex items-center gap-1.5'>
                <i class='fa-solid fa-paperclip text-[11px]'></i>
                <span>{$attachText}</span>
                <input type='file' id='reply-attachments-input' name='attachments[]' multiple class='hidden' />
            </label>
            <span id='reply-attachments-names' class='text-xs text-muted truncate max-w-xs'></span>";
        }

        $boldText = sanitize((string)__('threads.bold'));
        $italicText = sanitize((string)__('threads.italic'));
        $codeText = sanitize((string)__('threads.code'));
        $linkText = sanitize((string)__('threads.link'));
        $quoteText = sanitize((string)__('threads.quote'));
        $boldPlaceholder = sanitize((string)__('threads.format_bold_placeholder'));
        $italicPlaceholder = sanitize((string)__('threads.format_italic_placeholder'));
        $codePlaceholder = sanitize((string)__('threads.format_code_placeholder'));
        $linkPlaceholder = sanitize((string)__('threads.format_link_placeholder'));
        $quotePlaceholder = sanitize((string)__('threads.format_quote_placeholder'));
        $linkPromptTitle = sanitize((string)__('threads.link_prompt_title'));
        $linkPromptPlaceholder = sanitize((string)__('threads.link_prompt_placeholder'));

        $submittingLabel = sanitize((string)__('threads.submitting'));
        $emptyReplyMsg = sanitize((string)__('threads.reply_empty_warning'));
        $replyFailedMsg = sanitize((string)__('threads.reply_failed'));
        $lockedTitle = sanitize((string)__('theme.thread_locked_title'));
        $lockedWritingMsg = sanitize((string)__('threads.locked_while_writing'));
        $lockedWritingShort = sanitize((string)__('threads.locked_while_writing_short'));
        $lockedConfirmText = sanitize((string)__('admin.common.ok'));
        $replyErrorMsg = sanitize((string)__('threads.reply_error'));
        $connErrorMsg = sanitize((string)__('threads.connection_error'));

        $previewEmptyText = sanitize((string)__('threads.preview_empty'));
        $previewLoadingText = sanitize((string)__('threads.preview_loading'));

        $guestNicknameField = '';
        if ($status === 'guest_allowed') {
            $guestService = new \App\Auth\GuestIdentityService();
            $storedNickname = sanitize($guestService->getStoredNickname() ?? '');
            $nickLabel = sanitize((string)__('auth.guest_nickname_label'));
            $nickPlaceholder = sanitize((string)__('auth.guest_nickname_placeholder'));
            $nickNotice = sanitize((string)__('threads.guest_posting_notice'));
            $guestNicknameField = "<div class='form-group w-full mb-3'>
                <label for='guest_nickname' class='block text-xs font-medium text-muted mb-1'>{$nickLabel} <span class='text-danger'>*</span></label>
                <input type='text' id='guest_nickname' name='guest_nickname' value='{$storedNickname}' placeholder='{$nickPlaceholder}' required minlength='3' maxlength='30' class='form-input w-full' />
                <p class='text-xs text-muted mt-1'>{$nickNotice}</p>
            </div>";
        }

        return "<div class='thread-reply-card card p-6 mb-6 w-full' id='reply-editor'>
            <div class='thread-reply-card__header flex items-center justify-between pb-4 mb-4 border-b flex-wrap gap-2'>
                <div class='flex items-center gap-3'>
                    <div class='category-card__icon category-card__icon--sm text-sm'>
                        <i class='fa-solid fa-reply'></i>
                    </div>
                    <h3 class='page-title text-lg m-0'>{$replyLabel}</h3>
                </div>
                <div class='flex items-center gap-2'>
                    {$previewBtnHtml}
                </div>
            </div>
            <form action='{$replyAction}' method='POST' enctype='multipart/form-data' class='reply-card__form flex flex-col gap-4' data-validate='true' id='reply-form'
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
                <div class='reply-composer-container rounded-xl border border-white/10 bg-surface-elevated focus-within:border-primary transition-all overflow-hidden'>
                    <div class='reply-toolbar flex items-center gap-1 p-2 border-b border-white/10 bg-white/[0.02] flex-wrap'>
                        <button type='button' class='reply-toolbar__btn p-1.5 rounded hover:bg-white/10 text-muted hover:text-white transition-colors' data-format='bold' data-placeholder='{$boldPlaceholder}' title='{$boldText}' aria-label='{$boldText}'><i class='fa-solid fa-bold'></i></button>
                        <button type='button' class='reply-toolbar__btn p-1.5 rounded hover:bg-white/10 text-muted hover:text-white transition-colors' data-format='italic' data-placeholder='{$italicPlaceholder}' title='{$italicText}' aria-label='{$italicText}'><i class='fa-solid fa-italic'></i></button>
                        <button type='button' class='reply-toolbar__btn p-1.5 rounded hover:bg-white/10 text-muted hover:text-white transition-colors' data-format='code' data-placeholder='{$codePlaceholder}' title='{$codeText}' aria-label='{$codeText}'><i class='fa-solid fa-code'></i></button>
                        <button type='button' class='reply-toolbar__btn p-1.5 rounded hover:bg-white/10 text-muted hover:text-white transition-colors' data-format='link' data-placeholder='{$linkPlaceholder}' data-link-prompt-title='{$linkPromptTitle}' data-link-prompt-placeholder='{$linkPromptPlaceholder}' title='{$linkText}' aria-label='{$linkText}'><i class='fa-solid fa-link'></i></button>
                        <button type='button' class='reply-toolbar__btn p-1.5 rounded hover:bg-white/10 text-muted hover:text-white transition-colors' data-format='quote' data-placeholder='{$quotePlaceholder}' title='{$quoteText}' aria-label='{$quoteText}'><i class='fa-solid fa-quote-left'></i></button>
                    </div>
                    <textarea name='content' id='thread-reply-textarea' rows='5' class='form-textarea form-textarea--reply w-full p-4 border-0 bg-transparent focus:ring-0 focus:outline-none' placeholder='{$placeholder}' required></textarea>
                </div>
                <div id='reply-preview-box' class='reply-preview-box hidden p-4 rounded-xl bg-surface-elevated border border-white/10 text-sm leading-relaxed' role='region' aria-label='Preview' data-empty-text='{$previewEmptyText}' data-loading-text='{$previewLoadingText}'></div>
                <div class='flex items-center justify-between flex-wrap gap-4 pt-2'>
                    <div class='flex items-center gap-3'>
                        {$attachmentsHtml}
                    </div>
                    <button type='submit' class='btn btn--primary inline-flex items-center gap-2' id='reply-submit-btn' data-submitting-label='{$submittingLabel}'>
                        <i class='fa-solid fa-paper-plane text-xs'></i>
                        <span>{$replyLabel}</span>
                    </button>
                </div>
            </form>
        </div>";
    }
}
