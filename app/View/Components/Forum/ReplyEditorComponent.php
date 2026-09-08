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

        $isLocked = !empty(is_object($thread) ? ($thread->is_locked ?? false) : ($thread['is_locked'] ?? false));
        if ($isLocked) {
            $lockedMsg = (string)__('threads.locked_message');
            $lockedTitle = (string)__('admin.common.locked');
            return "<div class='card bg-amber-500/10 border border-amber-500/30 rounded-2xl p-6 shadow-xl mb-6 w-full text-center'>
                <div class='w-12 h-12 rounded-xl bg-amber-500/20 border border-amber-500/30 flex items-center justify-center text-amber-400 text-xl mx-auto mb-3'>
                    <i class='fa-solid fa-lock'></i>
                </div>
                <h3 class='text-lg font-bold text-white mb-1'>{$lockedTitle}</h3>
                <p class='text-sm text-dark-muted mb-0'>{$lockedMsg}</p>
            </div>";
        }

        $userId = current_user_id() ?? 0;
        if ($userId <= 0) {
            $loginUrl = function_exists('route') ? route('login') : '/login';
            $registerUrl = function_exists('route') ? route('register') : '/register';
            $guestPrompt = (string)__('theme.sidebar.guest_desc');
            $loginText = (string)__('auth.login_title');
            $registerText = (string)__('auth.register_title');

            return "<div class='card bg-dark-surface/60 backdrop-blur-md border border-white/10 rounded-2xl p-8 shadow-xl mb-6 w-full text-center'>
                <div class='w-12 h-12 rounded-xl bg-brand-600/10 border border-white/10 flex items-center justify-center text-brand-500 text-xl mx-auto mb-3'>
                    <i class='fa-solid fa-user-lock'></i>
                </div>
                <h3 class='text-lg font-bold text-white mb-2'>" . htmlspecialchars((string)__('theme.sidebar.welcome_guest')) . "</h3>
                <p class='text-sm text-dark-muted max-w-md mx-auto mb-5'>{$guestPrompt}</p>
                <div class='flex items-center justify-center gap-3'>
                    <a href='{$loginUrl}' class='btn btn--primary px-5 py-2 text-sm font-semibold rounded-xl'>{$loginText}</a>
                    <a href='{$registerUrl}' class='btn btn--outline px-5 py-2 text-sm font-semibold rounded-xl'>{$registerText}</a>
                </div>
            </div>";
        }

        $tId = is_object($thread) ? (int)($thread->id ?? 0) : (int)($thread['id'] ?? 0);
        $replyAction = function_exists('route') ? route('posts.store') : '/posts';
        $replyLabel = (string)__('messages.leave_reply');
        $placeholder = (string)__('threads.preview_placeholder_content');

        return "<div class='thread-reply-card bg-dark-surface/60 backdrop-blur-md border border-white/10 rounded-2xl p-6 shadow-xl mb-6 w-full' id='reply-form-section'>
            <div class='flex items-center gap-3 pb-4 mb-4 border-b border-white/5'>
                <div class='w-8 h-8 rounded-lg bg-brand-600/10 border border-white/10 flex items-center justify-center text-brand-500 text-sm'>
                    <i class='fa-solid fa-reply'></i>
                </div>
                <h2 class='text-lg font-bold text-white tracking-tight m-0'>{$replyLabel}</h2>
            </div>
            <form action='{$replyAction}' method='POST' class='flex flex-col gap-4' data-validate='true'>
                <input type='hidden' name='thread_id' value='{$tId}' />
                <div class='form-group w-full'>
                    <textarea name='content' id='reply-content' class='textarea w-full bg-white/[0.03] border border-white/10 rounded-xl p-4 text-white text-sm focus:border-brand-500 focus:outline-none transition-colors min-h-[140px]' placeholder='{$placeholder}' required></textarea>
                </div>
                <div class='flex items-center justify-between flex-wrap gap-4 pt-2'>
                    <div class='text-xs text-dark-muted'>
                        <i class='fa-brands fa-markdown mr-1'></i>Markdown
                    </div>
                    <button type='submit' class='btn btn--primary px-6 py-2.5 text-sm font-bold rounded-xl inline-flex items-center gap-2'>
                        <i class='fa-solid fa-paper-plane text-xs'></i>
                        <span>{$replyLabel}</span>
                    </button>
                </div>
            </form>
        </div>";
    }
}
