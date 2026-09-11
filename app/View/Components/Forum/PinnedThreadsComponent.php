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

        if (array_key_exists('pinned_threads', $slots)) {
            $pinnedThreads = is_array($slots['pinned_threads']) ? $slots['pinned_threads'] : [];
        } else {
            $catId = isset($slots['category']) ? (int)($slots['category']->id ?? ($slots['category']['id'] ?? 0)) : 0;
            if ($catId > 0) {
                $provider = new ThreadDataProvider();
                $pinnedThreads = $provider->getData([
                    'category_id' => $catId,
                    'only_pinned' => true,
                    'enrich' => true,
                    'limit' => 20,
                ]);
            } else {
                $pinnedThreads = [];
            }
        }

        if (empty($pinnedThreads)) {
            return '';
        }

        $widgetId = (string)($slots['widget_id'] ?? ($props['widget_id'] ?? uniqid('pt_', false)));
        $bodyId = "pinned-threads-body-{$widgetId}";
        $title = $this->sanitize((string)($p['title'] ?: __('messages.pinned')));
        $collapseLabel = (string)__('theme.sections.collapse');
        $expandLabel = (string)__('theme.sections.expand');
        $catId = isset($slots['category']) ? (int)($slots['category']->id ?? ($slots['category']['id'] ?? 0)) : 0;
        $contextKey = $catId > 0 ? "cat_{$catId}" : 'home';
        $storageKey = "collapse_{$contextKey}_{$widgetId}";
        $pinnedCount = count($pinnedThreads);

        $html = "<section class='panel pinned-thread-section forum-card' id='widget-{$widgetId}'>
            <div class='panel__header'>
                <h2 class='panel__title'>
                    <span class='panel__title-icon'>
                        <i class='fa-solid fa-thumbtack'></i>
                    </span>
                    <span>{$title}</span>
                </h2>
                <div class='panel__actions'>
                    <span class='badge badge--primary'>{$pinnedCount}</span>
                    <button type='button' class='panel__collapse-btn' data-collapse-target='#{$bodyId}' aria-controls='{$bodyId}' data-collapse-storage='{$storageKey}' aria-expanded='true' aria-label='{$collapseLabel}' data-collapse-expand-label='{$expandLabel}' data-collapse-collapse-label='{$collapseLabel}'>
                        <i class='fa-solid fa-chevron-up panel__collapse-icon'></i>
                    </button>
                </div>
            </div>
            <div id='{$bodyId}' class='profile-thread-list w-full'>";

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
                ? "<img src='" . htmlspecialchars($authorAvatar) . "' alt='{$authorName}' class='thread-card__avatar' />"
                : "<span class='avatar-fallback avatar-fallback--md'>{$initials}</span>";

            $html .= "<div class='thread-card thread-card--pinned'>
                <div class='thread-card__body'>
                    {$avatarHtml}
                    <div class='thread-card__content'>
                        <div class='thread-card__header'>
                            <span class='badge badge--primary'>
                                <i class='fa-solid fa-thumbtack mr-1'></i>" . htmlspecialchars((string)__('messages.pinned')) . "
                            </span>";

            if ($prefixName !== null) {
                $html .= "<span class='badge badge--outline'>{$prefixName}</span>";
            }
            if ($isSolved) {
                $html .= "<span class='badge badge--success'><i class='fa-solid fa-check mr-1'></i>" . htmlspecialchars((string)__('threads.solution_badge')) . "</span>";
            }
            if ($isLocked) {
                $html .= "<span class='badge badge--warning'><i class='fa-solid fa-lock mr-1'></i>" . htmlspecialchars((string)__('admin.common.locked')) . "</span>";
            }

            $html .= "<h3 class='thread-card__title'>
                            <a href='{$threadUrl}'>{$tTitle}</a>
                        </h3>
                    </div>
                    <div class='thread-card__meta'>
                        <span>{$authorName}</span>
                        <span>&bull;</span>
                        <span>{$createdAt}</span>
                    </div>
                </div>
            </div>
            <div class='thread-card__stats'>
                <div class='thread-card__replies'>
                    <span class='thread-card__replies-count'>{$replyCount}</span> " . htmlspecialchars((string)__('messages.replies')) . "
                </div>
            </div>
        </div>";
        }

        $html .= "</div></section>";
        return $html;
    }
}
