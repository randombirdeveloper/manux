<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;
use App\View\DataBinding\ThreadDataProvider;
use Throwable;

class LastTopicsComponent extends AbstractComponent
{
    private ?ThreadDataProvider $dataProvider;

    public function __construct(?ThreadDataProvider $dataProvider = null)
    {
        $this->dataProvider = $dataProvider;
    }

    public function getName(): string
    {
        return 'last-topics';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'clock-rotate-left';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => '',
            'limit' => 8,
            'manual_order' => [],
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'limit' => 'number',
            'manual_order' => 'sortable-list',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $limit = isset($p['limit']) ? max(1, min(50, (int)$p['limit'])) : 8;
        $widgetId = (string)($slots['widget_id'] ?? ($props['widget_id'] ?? uniqid('lt_', false)));

        $defaultTitle = (string)__('components.forum.last_topics');
        $title = !empty($p['title']) ? (string)$p['title'] : $defaultTitle;

        $threads = [];
        $hasError = false;

        if (array_key_exists('last_topics', $slots)) {
            $threads = is_array($slots['last_topics']) ? $slots['last_topics'] : [];
            if (count($threads) > $limit) {
                $threads = array_slice($threads, 0, $limit);
            }
        } elseif (array_key_exists('threads', $slots)) {
            $threads = is_array($slots['threads']) ? $slots['threads'] : [];
            if (count($threads) > $limit) {
                $threads = array_slice($threads, 0, $limit);
            }
        } else {
            try {
                $provider = $this->dataProvider ?? new ThreadDataProvider();
                $threads = $provider->getData([
                    'limit' => $limit,
                    'sort' => 'latest',
                    'enrich' => true,
                ]);
            } catch (Throwable) {
                $hasError = true;
                $threads = [];
            }
        }

        $manualOrder = (array)($p['manual_order'] ?? []);
        if (!empty($manualOrder) && !empty($threads)) {
            $orderMap = array_flip(array_map('intval', $manualOrder));
            usort($threads, static function ($a, $b) use ($orderMap): int {
                $posA = $orderMap[(int)($a->id ?? 0)] ?? 999999;
                $posB = $orderMap[(int)($b->id ?? 0)] ?? 999999;
                return $posA <=> $posB;
            });
        }

        $items = [];
        foreach ($threads as $t) {
            $tid = (int)($t->id ?? 0);
            $topicTitle = localized_value((string)($t->title ?? ''));
            $rawAuthorName = !empty($t->author_name)
                ? (string)$t->author_name
                : (!empty($t->username) ? (string)$t->username : (string)__('threads.anonymous_author'));
            $authorAvatar = \App\Core\UploadPathConfig::getAvatarUrl((string)($t->author_avatar ?? ($t->avatar ?? '')));
            $initials = mb_strtoupper(mb_substr($rawAuthorName !== '' ? $rawAuthorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
            $createdAt = substr((string)($t->created_at ?? ''), 0, 10);
            $replyCount = (int)($t->reply_count ?? ($t->posts_count ?? 0));

            $catName = !empty($t->category_name) ? localized_value((string)$t->category_name) : '';
            $catSlug = !empty($t->category_slug) ? (string)$t->category_slug : (string)($t->category_id ?? '');
            $catId = (int)($t->category_id ?? 0);
            $catUrl = '';
            if ($catId > 0) {
                $catUrl = function_exists('route') && $catSlug !== ''
                    ? route('categories.show', ['slug' => $catSlug, 'id' => (string)$catId])
                    : route('categories.show', ['slug' => $catSlug]);
            }

            $threadUrl = function_exists('thread_url')
                ? thread_url($t)
                : (function_exists('route') ? route('threads.show', ['slug' => ($t->slug ?? $tid), 'id' => $tid]) : "/threads/{$tid}");

            $items[] = [
                'id' => $tid,
                'title' => $topicTitle,
                'author_name' => $rawAuthorName,
                'author_avatar' => $authorAvatar,
                'initials' => $initials,
                'created_at' => $createdAt,
                'reply_count' => $replyCount,
                'cat_name' => $catName,
                'cat_url' => $catUrl,
                'thread_url' => $threadUrl,
            ];
        }

        $emptyCardHtml = (!$hasError && empty($items))
            ? render_status_card([
                'variant' => 'info',
                'icon' => 'fa-solid fa-comments',
                'title' => (string)__('components.forum.no_threads'),
                'message' => (string)__('theme.empty.create_first_thread'),
            ])
            : '';

        return $this->renderView('theme.default.block.forum.last_topics', [
            'widget_id' => $widgetId,
            'body_id' => "last-topics-body-{$widgetId}",
            'title' => $title,
            'topics_count' => count($items),
            'topics_label' => (string)__('admin.nav.topics'),
            'has_error' => $hasError,
            'error_msg' => (string)__('components.forum.load_error'),
            'retry_label' => (string)__('components.forum.retry'),
            'all_topics_url' => route('threads.index'),
            'view_all_label' => (string)__('components.forum.view_all_topics'),
            'replies_label' => (string)__('messages.replies'),
            'empty_card_html' => $emptyCardHtml,
            'items' => $items,
        ]);
    }
}
