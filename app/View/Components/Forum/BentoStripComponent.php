<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;
use App\View\DataBinding\ThreadDataProvider;
use Throwable;

final class BentoStripComponent extends AbstractComponent
{
    private ?ThreadDataProvider $dataProvider;

    public function __construct(?ThreadDataProvider $dataProvider = null)
    {
        $this->dataProvider = $dataProvider;
    }

    public function getName(): string
    {
        return 'bento-strip';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'table-cells-large';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => '',
            'limit' => 3,
            'show_pinned_badge' => true,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'limit' => 'number',
            'show_pinned_badge' => 'boolean',
        ];
    }

    public function resolveContext(array $props = [], array $slots = []): array
    {
        $p = $this->mergeProps($props);
        $limit = isset($p['limit']) ? max(1, min(12, (int)$p['limit'])) : 3;
        $widgetId = (string)($slots['widget_id'] ?? ($props['widget_id'] ?? uniqid('bs_', false)));
        $title = !empty($p['title']) ? (string)$p['title'] : (string)__('season_hub.title');

        $rawThreads = [];
        if (array_key_exists('threads', $slots) && is_array($slots['threads'])) {
            $rawThreads = $slots['threads'];
        } elseif (array_key_exists('pinned_threads', $slots) && is_array($slots['pinned_threads'])) {
            $rawThreads = $slots['pinned_threads'];
        } else {
            try {
                $provider = $this->dataProvider ?? new ThreadDataProvider();
                $rawThreads = $provider->getData([
                    'limit' => $limit,
                    'sort' => 'latest',
                    'enrich' => true,
                ]);
            } catch (Throwable) {
                $rawThreads = [];
            }
        }

        $sliced = array_slice($rawThreads, 0, $limit);
        $items = [];
        foreach ($sliced as $idx => $item) {
            $isObj = is_object($item);
            $id = (int)($isObj ? ($item->id ?? 0) : ($item['id'] ?? 0));
            $rawTitle = (string)($isObj ? ($item->title ?? '') : ($item['title'] ?? ''));
            $bTitle = localized_value($rawTitle);
            $rawAuthor = (string)($isObj
                ? ($item->author_name ?? ($item->username ?? __('threads.anonymous_author')))
                : ($item['author_name'] ?? ($item['username'] ?? __('threads.anonymous_author'))));
            $replies = (int)($isObj
                ? ($item->reply_count ?? ($item->posts_count ?? 0))
                : ($item['reply_count'] ?? ($item['posts_count'] ?? 0)));
            $pinned = !empty($isObj ? ($item->is_pinned ?? false) : ($item['is_pinned'] ?? false));
            $url = function_exists('thread_url')
                ? thread_url($item)
                : (function_exists('route') ? route('threads.show', ['slug' => $id, 'id' => $id]) : "/threads/{$id}");

            $items[] = [
                'id' => $id,
                'title' => $bTitle,
                'author_name' => $rawAuthor,
                'reply_count' => $replies,
                'reply_count_formatted' => number_format($replies),
                'is_pinned' => $pinned,
                'is_first' => ($idx === 0),
                'thread_url' => $url,
            ];
        }

        return array_merge($p, $slots, [
            'props' => $p,
            'slots' => $slots,
            'widget_id' => $widgetId,
            'title' => $title,
            'show_pinned_badge' => (bool)($p['show_pinned_badge'] ?? true),
            'pinned_label' => (string)__('messages.pinned'),
            'season_hub_label' => (string)__('season_hub.title'),
            'forum_badge_label' => (string)__('feeds.badge_forum'),
            'replies_label' => (string)__('messages.replies'),
            'continue_reading_label' => (string)__('feeds.continue_reading'),
            'items' => $items,
        ]);
    }

    public function render(array $props = [], array $slots = []): string
    {
        $context = $this->resolveContext($props, $slots);
        if (empty($context['items'])) {
            return '';
        }
        return $this->renderView('theme.default.block.forum.bento_strip', $context);
    }
}
