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

        $threadUrl = (string)($slots['threadUrl'] ?? (function_exists('route') ? route('threads.show', ['id' => $tId]) : "/threads/{$tId}"));
        $loginUrl = (string)($replyAvail['login_url'] ?? ((function_exists('route') ? route('login') : '/login') . '?return_to=' . urlencode($threadUrl . '#reply-editor')));
        $registerUrl = function_exists('route') ? route('register') : '/register';

        $status = $replyAvail['status'] ?? ($isLocked ? 'locked' : ($currentUserId <= 0 ? 'guest' : 'authorized'));

        if ($status === 'locked' || $isLocked) {
            $lockedMsg = htmlspecialchars((string)__('threads.locked_reply_closed'));
            $lockedTitle = htmlspecialchars((string)__('theme.thread_locked_title'));
            return "<div id='reply-editor' class='reply-editor-wrapper'>
                <div class='thread-locked-notice'>
                    <span class='thread-lock-icon' aria-hidden='true'><i class='fa-solid fa-lock'></i></span>
                    <div><strong>{$lockedTitle}</strong><p>{$lockedMsg}</p></div>
                </div>
            </div>";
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

        $replyAction = function_exists('route') && $tId > 0
            ? route('posts.store', ['threadId' => $tId])
            : ($tId > 0 ? "/threads/{$tId}/reply" : '/posts');
        $replyLabel = (string)__('messages.leave_reply');
        $placeholder = (string)__('messages.write_your_reply');

        $csrfField = function_exists('csrf_field') ? csrf_field() : '';
        if ($csrfField === '' && function_exists('csrf_token')) {
            $token = csrf_token();
            $csrfField = "<input type='hidden' name='_token' value='" . htmlspecialchars($token) . "' />";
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

        $boldText = htmlspecialchars((string)__('threads.bold'));
        $italicText = htmlspecialchars((string)__('threads.italic'));
        $codeText = htmlspecialchars((string)__('threads.code'));
        $linkText = htmlspecialchars((string)__('threads.link'));
        $quoteText = htmlspecialchars((string)__('threads.quote'));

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
            <form action='{$replyAction}' method='POST' enctype='multipart/form-data' class='reply-card__form flex flex-col gap-4' data-validate='true' id='reply-form'>
                {$csrfField}
                <input type='hidden' name='thread_id' value='{$tId}' />
                <div class='reply-toolbar flex items-center gap-1 p-1.5 rounded-lg bg-surface-elevated border border-white/10 flex-wrap'>
                    <button type='button' class='reply-toolbar__btn p-1.5 rounded hover:bg-surface-hover text-muted hover:text-white' data-format='bold' title='{$boldText}' aria-label='{$boldText}'><i class='fa-solid fa-bold'></i></button>
                    <button type='button' class='reply-toolbar__btn p-1.5 rounded hover:bg-surface-hover text-muted hover:text-white' data-format='italic' title='{$italicText}' aria-label='{$italicText}'><i class='fa-solid fa-italic'></i></button>
                    <button type='button' class='reply-toolbar__btn p-1.5 rounded hover:bg-surface-hover text-muted hover:text-white' data-format='code' title='{$codeText}' aria-label='{$codeText}'><i class='fa-solid fa-code'></i></button>
                    <button type='button' class='reply-toolbar__btn p-1.5 rounded hover:bg-surface-hover text-muted hover:text-white' data-format='link' title='{$linkText}' aria-label='{$linkText}'><i class='fa-solid fa-link'></i></button>
                    <button type='button' class='reply-toolbar__btn p-1.5 rounded hover:bg-surface-hover text-muted hover:text-white' data-format='quote' title='{$quoteText}' aria-label='{$quoteText}'><i class='fa-solid fa-quote-left'></i></button>
                </div>
                <div class='form-group w-full mb-0'>
                    <textarea name='content' id='thread-reply-textarea' rows='5' class='form-textarea form-textarea--reply w-full rounded-xl p-4' placeholder='{$placeholder}' required></textarea>
                </div>
                <div id='reply-preview-box' class='reply-preview-box hidden p-4 rounded-xl bg-surface-elevated border border-white/10 text-sm leading-relaxed' role='region' aria-label='Preview'></div>
                <div class='flex items-center justify-between flex-wrap gap-4 pt-2'>
                    <div class='flex items-center gap-3'>
                        {$attachmentsHtml}
                    </div>
                    <button type='submit' class='btn btn--primary inline-flex items-center gap-2' id='reply-submit-btn'>
                        <i class='fa-solid fa-paper-plane text-xs'></i>
                        <span>{$replyLabel}</span>
                    </button>
                </div>
            </form>
        </div>";
    }
}
