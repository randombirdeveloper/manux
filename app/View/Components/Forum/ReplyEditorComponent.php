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
        $thread = $slots['thread'] ?? null;
        if ($thread === null) {
            return '';
        }

        $p = $this->mergeProps($props);
        $showPreview = !empty($p['show_preview']);
        $showAttachments = !empty($p['show_attachments']);

        $isLocked = !empty(is_object($thread) ? ($thread->is_locked ?? false) : ($thread['is_locked'] ?? false));
        if ($isLocked) {
            $lockedMsg = (string)__('threads.locked_message');
            $lockedTitle = (string)__('admin.common.locked');
            return "<div class='card p-6 mb-6 w-full text-center'>
                <div class='locked-icon-wrap'>
                    <i class='fa-solid fa-lock'></i>
                </div>
                <h3 class='page-title text-lg mb-1'>{$lockedTitle}</h3>
                <p class='text-sm text-muted mb-0'>{$lockedMsg}</p>
            </div>";
        }

        $userId = current_user_id() ?? 0;
        if ($userId <= 0) {
            $loginUrl = function_exists('route') ? route('login') : '/login';
            $registerUrl = function_exists('route') ? route('register') : '/register';
            $guestPrompt = (string)__('theme.sidebar.guest_desc');
            $loginText = (string)__('auth.login_title');
            $registerText = (string)__('auth.register_title');

            return "<div class='card p-8 mb-6 w-full text-center'>
                <div class='guest-icon-wrap'>
                    <i class='fa-solid fa-user-lock'></i>
                </div>
                <h3 class='page-title text-lg mb-2'>" . htmlspecialchars((string)__('theme.sidebar.welcome_guest')) . "</h3>
                <p class='text-sm text-muted mb-5 guest-prompt'>{$guestPrompt}</p>
                <div class='flex items-center justify-center gap-3'>
                    <a href='{$loginUrl}' class='btn btn--primary'>{$loginText}</a>
                    <a href='{$registerUrl}' class='btn btn--outline'>{$registerText}</a>
                </div>
            </div>";
        }

        $tId = is_object($thread) ? (int)($thread->id ?? 0) : (int)($thread['id'] ?? 0);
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
            $previewBtnHtml = "<button type='button' class='btn btn--ghost btn--sm text-xs text-muted hover:text-white inline-flex items-center gap-1.5' data-action='toggle-reply-preview'>
                <i class='fa-solid fa-eye text-[11px]'></i>
                <span>{$previewText}</span>
            </button>";
        }

        $attachmentsHtml = '';
        if ($showAttachments) {
            $attachText = (string)__('admin.common.upload');
            $attachmentsHtml = "<label for='reply-attachments-input' class='btn btn--ghost btn--sm text-xs text-muted hover:text-white inline-flex items-center gap-1.5 cursor-pointer'>
                <i class='fa-solid fa-paperclip text-[11px]'></i>
                <span>{$attachText}</span>
                <input type='file' id='reply-attachments-input' name='attachments[]' multiple class='hidden' />
            </label>";
        }

        return "<div class='thread-reply-card card p-6 mb-6 w-full' id='reply-form-section'>
            <div class='thread-reply-card__header flex items-center justify-between pb-4 mb-4 border-b'>
                <div class='flex items-center gap-3'>
                    <div class='category-card__icon category-card__icon--sm text-sm'>
                        <i class='fa-solid fa-reply'></i>
                    </div>
                    <h2 class='page-title text-lg m-0'>{$replyLabel}</h2>
                </div>
                <div class='flex items-center gap-2'>
                    {$previewBtnHtml}
                    {$attachmentsHtml}
                </div>
            </div>
            <form action='{$replyAction}' method='POST' enctype='multipart/form-data' class='flex flex-col gap-4' data-validate='true'>
                {$csrfField}
                <input type='hidden' name='thread_id' value='{$tId}' />
                <div class='form-group w-full mb-0'>
                    <textarea name='content' id='reply-content' class='form-textarea form-textarea--reply' placeholder='{$placeholder}' required></textarea>
                </div>
                <div class='flex items-center justify-between flex-wrap gap-4 pt-2'>
                    <div class='text-xs text-muted'>
                        <i class='fa-brands fa-markdown mr-1'></i>Markdown
                    </div>
                    <button type='submit' class='btn btn--primary'>
                        <i class='fa-solid fa-paper-plane text-xs'></i>
                        <span>{$replyLabel}</span>
                    </button>
                </div>
            </form>
        </div>";
    }
}
