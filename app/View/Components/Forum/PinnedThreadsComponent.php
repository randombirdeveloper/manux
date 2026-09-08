<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;
use App\View\DataBinding\ThreadDataProvider;

final class PinnedThreadsComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'pinned-threads';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'thumbtack';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => (string)__('messages.pinned'),
            'collapsible' => true,
            'show_on_all_pages' => false,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'collapsible' => 'boolean',
            'show_on_all_pages' => 'boolean',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $page = max(1, (int)($slots['pagination']['page'] ?? ($slots['thread_page'] ?? 1)));
        if ($page > 1 && empty($p['show_on_all_pages'])) {
            return '';
        }

        $pinnedThreads = $slots['pinned_threads'] ?? [];
        if (empty($pinnedThreads)) {
            $catId = isset($slots['category']) ? (int)($slots['category']->id ?? ($slots['category']['id'] ?? 0)) : 0;
            if ($catId > 0) {
                $provider = new ThreadDataProvider();
                $pinnedThreads = $provider->getData([
                    'category_id' => $catId,
                    'only_pinned' => true,
                    'enrich' => true,
                    'limit' => 20,
                ]);
            }
        }

        if (empty($pinnedThreads)) {
            return '';
        }

        $widgetId = (string)($slots['widget_id'] ?? ($props['widget_id'] ?? uniqid('pt_', false)));
        $bodyId = "pinned-threads-body-{$widgetId}";
        $title = $this->sanitize((string)($p['title'] ?: __('messages.pinned')));

        $html = "<div class='bg-dark-surface/60 backdrop-blur-md border border-brand-500/20 rounded-2xl p-6 shadow-xl mb-6 w-full'>
            <div class='flex items-center justify-between mb-4'>
                <h2 class='text-lg font-bold flex items-center gap-2.5 text-white tracking-tight m-0'>
                    <span class='w-7 h-7 rounded-lg bg-brand-600/20 border border-brand-500/30 flex items-center justify-center text-brand-500 text-xs'>
                        <i class='fa-solid fa-thumbtack'></i>
                    </span>
                    <span>{$title}</span>
                </h2>
                <div class='flex items-center gap-2'>
                    <span class='text-xs font-semibold px-2.5 py-0.5 rounded-full bg-brand-600/15 border border-brand-500/20 text-brand-400'>" . count($pinnedThreads) . "</span>
                    <button type='button' class='p-1.5 text-dark-muted hover:text-white rounded-lg hover:bg-white/5 transition-colors cursor-pointer' data-collapse-target='#{$bodyId}' data-collapse-storage='collapse_{$bodyId}' aria-expanded='true' aria-label='{$title}'>
                        <i class='fa-solid fa-chevron-up text-xs transition-transform duration-200'></i>
                    </button>
                </div>
            </div>
            <div id='{$bodyId}' class='flex flex-col gap-2.5 w-full transition-all duration-200'>";

        foreach ($pinnedThreads as $thread) {
            $tId = (int)($thread->id ?? 0);
            $tTitle = $this->sanitize((string)($thread->title ?? ''));
            $authorName = $this->sanitize((string)($thread->author_name ?? ($thread->username ?? __('admin.common.admin_user'))));
            $authorAvatar = (string)($thread->author_avatar ?? ($thread->avatar ?? ''));
            $initials = mb_strtoupper(mb_substr($authorName !== '' ? $authorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
            $threadUrl = function_exists('route') ? route('threads.show', ['id' => $tId]) : '/threads/' . $tId;
            $replyCount = (int)($thread->reply_count ?? ($thread->posts_count ?? 0));
            $viewCount = (int)($thread->views ?? 0);
            $createdAt = $this->sanitize(substr((string)($thread->created_at ?? ''), 0, 10));
            $prefixName = !empty($thread->prefix_name) ? $this->sanitize((string)$thread->prefix_name) : null;
            $isLocked = !empty($thread->is_locked);
            $isSolved = !empty($thread->is_solved) || !empty($thread->has_solution);

            $avatarHtml = $authorAvatar !== ''
                ? "<img src='" . htmlspecialchars($authorAvatar) . "' alt='{$authorName}' class='w-9 h-9 rounded-xl object-cover border border-white/10 shrink-0' />"
                : "<div class='postbit__avatar-fallback w-9 h-9 text-xs rounded-xl shrink-0'>{$initials}</div>";

            $html .= "<div class='group bg-brand-600/[0.04] hover:bg-brand-600/[0.08] border border-brand-500/15 hover:border-brand-500/30 rounded-xl p-3.5 flex items-center justify-between gap-3 w-full transition-all duration-200'>
                <div class='flex items-center gap-3 min-w-0 flex-1'>
                    {$avatarHtml}
                    <div class='min-w-0 flex-1'>
                        <div class='flex items-center gap-1.5 flex-wrap mb-0.5'>
                            <span class='badge badge--primary text-[9px] font-bold px-1.5 py-0.5'>
                                <i class='fa-solid fa-thumbtack mr-1'></i>" . htmlspecialchars((string)__('messages.pinned')) . "
                            </span>";

            if ($prefixName !== null) {
                $html .= "<span class='prefix-badge text-[9px] font-semibold px-1.5 py-0.5 rounded bg-white/10 text-white'>{$prefixName}</span>";
            }
            if ($isSolved) {
                $html .= "<span class='badge badge--success text-[9px] px-1.5 py-0.5'><i class='fa-solid fa-check mr-1'></i>" . htmlspecialchars((string)__('threads.solution_badge')) . "</span>";
            }
            if ($isLocked) {
                $html .= "<span class='badge badge--warning text-[9px] px-1.5 py-0.5'><i class='fa-solid fa-lock mr-1'></i>" . htmlspecialchars((string)__('admin.common.locked')) . "</span>";
            }

            $html .= "</div>
                        <h3 class='text-sm font-bold m-0 truncate'>
                            <a href='{$threadUrl}' class='text-white hover:text-brand-400 transition-colors'>{$tTitle}</a>
                        </h3>
                        <div class='text-[11px] text-dark-muted flex items-center gap-2 mt-0.5'>
                            <span>{$authorName}</span>
                            <span>&bull;</span>
                            <span>{$createdAt}</span>
                        </div>
                    </div>
                </div>
                <div class='flex items-center gap-4 text-xs text-dark-muted shrink-0'>
                    <div class='text-right'>
                        <span class='font-bold text-white'>{$replyCount}</span> " . htmlspecialchars((string)__('messages.replies')) . "
                    </div>
                </div>
            </div>";
        }

        $html .= "</div></div>";
        return $html;
    }
}
