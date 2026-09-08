<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;

final class ThreadHeaderComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'thread-header';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'heading';
    }

    public function getDefaultProps(): array
    {
        return [
            'show_badges' => true,
            'show_actions' => true,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'show_badges' => 'boolean',
            'show_actions' => 'boolean',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $thread = $slots['thread'] ?? null;
        if ($thread === null) {
            return '';
        }

        $p = $this->mergeProps($props);
        $tId = is_object($thread) ? (int)($thread->id ?? 0) : (int)($thread['id'] ?? 0);
        $tTitle = $this->sanitize(is_object($thread) ? (string)($thread->title ?? '') : (string)($thread['title'] ?? ''));
        $authorName = $this->sanitize(is_object($thread)
            ? (string)($thread->author_name ?? ($thread->username ?? __('admin.common.admin_user')))
            : (string)($thread['author_name'] ?? ($thread['username'] ?? __('admin.common.admin_user'))));
        $createdAt = $this->sanitize(substr((string)(is_object($thread) ? ($thread->created_at ?? '') : ($thread['created_at'] ?? '')), 0, 10));
        $views = (int)(is_object($thread) ? ($thread->views ?? 0) : ($thread['views'] ?? 0));
        $replies = (int)($slots['totalReplies'] ?? (is_object($thread) ? ($thread->reply_count ?? 0) : ($thread['reply_count'] ?? 0)));

        $isPinned = !empty(is_object($thread) ? ($thread->is_pinned ?? false) : ($thread['is_pinned'] ?? false));
        $isLocked = !empty(is_object($thread) ? ($thread->is_locked ?? false) : ($thread['is_locked'] ?? false));
        $isSolved = !empty(is_object($thread) ? ($thread->is_solved ?? false) : ($thread['is_solved'] ?? false));

        $html = "<div class='thread-view__header bg-dark-surface/60 backdrop-blur-md border border-white/10 rounded-2xl p-6 shadow-xl mb-6 w-full'>
            <div class='flex items-start justify-between flex-wrap gap-4'>
                <div class='min-w-0 flex-1'>";

        if (!empty($p['show_badges'])) {
            $html .= "<div class='flex items-center gap-2 flex-wrap mb-2'>";
            if ($isPinned) {
                $html .= "<span class='badge badge--primary text-xs font-bold'>
                    <i class='fa-solid fa-thumbtack mr-1'></i>" . htmlspecialchars((string)__('messages.pinned')) . "
                </span>";
            }
            if ($isSolved) {
                $html .= "<span class='badge badge--success text-xs font-bold'>
                    <i class='fa-solid fa-check mr-1'></i>" . htmlspecialchars((string)__('threads.solution_badge')) . "
                </span>";
            }
            if ($isLocked) {
                $html .= "<span class='badge badge--warning text-xs font-bold'>
                    <i class='fa-solid fa-lock mr-1'></i>" . htmlspecialchars((string)__('admin.common.locked')) . "
                </span>";
            }
            $html .= "</div>";
        }

        $html .= "<h1 class='text-2xl lg:text-3xl font-bold text-white tracking-tight leading-snug m-0'>{$tTitle}</h1>
            <div class='flex items-center gap-3 text-xs text-dark-muted flex-wrap mt-3'>
                <span class='text-white font-medium'>{$authorName}</span>
                <span>&bull;</span>
                <time datetime='{$createdAt}'>{$createdAt}</time>
                <span>&bull;</span>
                <span>{$replies} " . htmlspecialchars((string)__('messages.replies')) . "</span>
                <span>&bull;</span>
                <span>{$views} " . htmlspecialchars((string)__('messages.views')) . "</span>
            </div>
        </div>";

        $html .= "</div></div>";
        return $html;
    }
}
