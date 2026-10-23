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
            'manual_order' => [],
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'collapsible' => 'boolean',
            'show_on_all_pages' => 'boolean',
            'manual_order' => 'sortable-list',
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

        $manualOrder = (array)($p['manual_order'] ?? []);
        if (!empty($manualOrder)) {
            $orderMap = array_flip(array_map('intval', $manualOrder));
            usort($pinnedThreads, static function ($a, $b) use ($orderMap): int {
                $posA = $orderMap[(int)($a->id ?? 0)] ?? 999999;
                $posB = $orderMap[(int)($b->id ?? 0)] ?? 999999;
                return $posA <=> $posB;
            });
        }

        $widgetId = (string)($slots['widget_id'] ?? ($props['widget_id'] ?? uniqid('pt_', false)));
        $catId = isset($slots['category']) ? (int)($slots['category']->id ?? ($slots['category']['id'] ?? 0)) : 0;
        $contextKey = $catId > 0 ? "cat_{$catId}" : 'home';

        $items = [];
        foreach ($pinnedThreads as $thread) {
            $rawAuthorName = !empty($thread->author_name)
                ? (string)$thread->author_name
                : (!empty($thread->username) ? (string)$thread->username : (string)__('threads.anonymous_author'));
            $authorAvatar = \App\Core\UploadPathConfig::getAvatarUrl((string)($thread->author_avatar ?? ($thread->avatar ?? '')));
            $initials = mb_strtoupper(mb_substr($rawAuthorName !== '' ? $rawAuthorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
            $replyCount = (int)($thread->reply_count ?? ($thread->posts_count ?? 0));
            $viewCount = (int)($thread->views ?? 0);

            $items[] = [
                'id' => (int)($thread->id ?? 0),
                'title' => localized_value((string)($thread->title ?? '')),
                'author_name' => $rawAuthorName,
                'author_avatar' => $authorAvatar,
                'initials' => $initials,
                'thread_url' => thread_url($thread),
                'reply_count_formatted' => number_format($replyCount),
                'view_count_formatted' => number_format($viewCount),
                'created_at' => substr((string)($thread->created_at ?? ''), 0, 10),
                'prefix_name' => !empty($thread->prefix_name) ? (string)$thread->prefix_name : null,
                'is_locked' => !empty($thread->is_locked),
                'is_solved' => !empty($thread->is_solved) || !empty($thread->has_solution),
            ];
        }

        return $this->renderView('theme.default.block.forum.pinned_threads', [
            'widget_id' => $widgetId,
            'body_id' => "pinned-threads-body-{$widgetId}",
            'storage_key' => "collapse_{$contextKey}_{$widgetId}",
            'title' => (string)($p['title'] ?: __('messages.pinned')),
            'collapse_label' => (string)__('theme.sections.collapse'),
            'expand_label' => (string)__('theme.sections.expand'),
            'pinned_count' => count($items),
            'pinned_label' => (string)__('messages.pinned'),
            'solved_label' => (string)__('threads.solution_badge'),
            'locked_label' => (string)__('admin.common.locked'),
            'replies_label' => (string)__('messages.replies'),
            'items' => $items,
        ]);
    }
}
