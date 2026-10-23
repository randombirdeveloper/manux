<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Core\UploadPathConfig;
use App\View\Components\AbstractComponent;
use App\View\DataBinding\ThreadDataProvider;
use Throwable;

final class WorkspacePortalComponent extends AbstractComponent
{
    private ?ThreadDataProvider $dataProvider;

    public function __construct(?ThreadDataProvider $dataProvider = null)
    {
        $this->dataProvider = $dataProvider;
    }

    public function getName(): string
    {
        return 'workspace-portal';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'table-list';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => '',
            'limit' => 6,
            'view_mode' => 'list',
            'show_view_switcher' => true,
            'show_preview_drawer' => true,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'limit' => 'number',
            'view_mode' => 'select:list,split',
            'show_view_switcher' => 'boolean',
            'show_preview_drawer' => 'boolean',
        ];
    }

    public function resolveContext(array $props = [], array $slots = []): array
    {
        $p = $this->mergeProps($props);
        $limit = isset($p['limit']) ? max(1, min(30, (int)$p['limit'])) : 6;
        $widgetId = (string)($slots['widget_id'] ?? ($props['widget_id'] ?? uniqid('wp_', false)));
        $title = !empty($p['title']) ? (string)$p['title'] : (string)__('theme.discussions.title');

        $rawThreads = [];
        if (array_key_exists('threads', $slots) && is_array($slots['threads'])) {
            $rawThreads = $slots['threads'];
        } elseif (array_key_exists('last_topics', $slots) && is_array($slots['last_topics'])) {
            $rawThreads = $slots['last_topics'];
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

        $totalCount = count($rawThreads);
        $sliced = array_slice($rawThreads, 0, $limit);
        $items = [];
        foreach ($sliced as $item) {
            $isObj = is_object($item);
            $id = (int)($isObj ? ($item->id ?? 0) : ($item['id'] ?? 0));
            $rawTitle = (string)($isObj ? ($item->title ?? '') : ($item['title'] ?? ''));
            $tTitle = localized_value($rawTitle);
            $rawAuthor = (string)($isObj
                ? ($item->author_name ?? ($item->username ?? __('threads.anonymous_author')))
                : ($item['author_name'] ?? ($item['username'] ?? __('threads.anonymous_author'))));
            $avatarRaw = (string)($isObj
                ? ($item->author_avatar ?? ($item->avatar ?? ''))
                : ($item['author_avatar'] ?? ($item['avatar'] ?? '')));
            $avatar = UploadPathConfig::getAvatarUrl($avatarRaw);
            $initials = mb_strtoupper(mb_substr($rawAuthor !== '' ? $rawAuthor : 'M', 0, 2, 'UTF-8'), 'UTF-8');
            $replies = (int)($isObj
                ? ($item->reply_count ?? ($item->posts_count ?? 0))
                : ($item['reply_count'] ?? ($item['posts_count'] ?? 0)));
            $views = (int)($isObj ? ($item->views ?? 0) : ($item['views'] ?? 0));
            $pinned = !empty($isObj ? ($item->is_pinned ?? false) : ($item['is_pinned'] ?? false));
            $solved = !empty($isObj
                ? (($item->is_solved ?? false) || ($item->has_solution ?? false))
                : (($item['is_solved'] ?? false) || ($item['has_solution'] ?? false)));
            $locked = !empty($isObj ? ($item->is_locked ?? false) : ($item['is_locked'] ?? false));
            $prefixId = (int)($isObj ? ($item->prefix_id ?? 0) : ($item['prefix_id'] ?? 0));
            $rawHtml = localized_value((string)($isObj ? ($item->content ?? '') : ($item['content'] ?? '')));
            $spacedHtml = (string)preg_replace('/<[^>]+>/u', ' ', $rawHtml);
            $rawContent = trim((string)preg_replace('/\s+/u', ' ', strip_tags(html_entity_decode($spacedHtml, ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
            $excerpt = mb_substr(
                $rawContent !== '' ? $rawContent : (string)__('threads.preview_placeholder_content'),
                0,
                180,
                'UTF-8'
            );
            $url = function_exists('thread_url')
                ? thread_url($item)
                : (function_exists('route') ? route('threads.show', ['slug' => $id, 'id' => $id]) : "/threads/{$id}");

            $items[] = [
                'id' => $id,
                'title' => $tTitle,
                'excerpt' => $excerpt,
                'author_name' => $rawAuthor,
                'author_avatar' => $avatar,
                'initials' => $initials,
                'reply_count' => $replies,
                'reply_count_formatted' => number_format($replies),
                'views' => $views,
                'views_formatted' => number_format($views),
                'is_pinned' => $pinned,
                'is_solved' => $solved,
                'is_locked' => $locked,
                'prefix_id' => $prefixId,
                'thread_url' => $url,
                'raw_thread' => $item,
            ];
        }

        $activeViewMode = (string)($_GET['view'] ?? ($p['view_mode'] ?? 'list'));

        return array_merge($p, $slots, [
            'props' => $p,
            'slots' => $slots,
            'widget_id' => $widgetId,
            'title' => $title,
            'total_count' => $totalCount,
            'active_view_mode' => $activeViewMode,
            'show_view_switcher' => (bool)($p['show_view_switcher'] ?? true),
            'show_preview_drawer' => (bool)($p['show_preview_drawer'] ?? true),
            'layout_selector_label' => (string)__('theme.layout_selector.title'),
            'view_single_label' => (string)__('theme.discussions.view_single'),
            'view_double_label' => (string)__('theme.discussions.view_double'),
            'pinned_label' => (string)__('messages.pinned'),
            'forum_badge_label' => (string)__('feeds.badge_forum'),
            'solved_label' => (string)__('threads.solution_badge'),
            'locked_label' => (string)__('theme.thread.locked'),
            'replies_label' => (string)__('messages.replies'),
            'views_label' => (string)__('messages.views'),
            'instant_view_label' => (string)__('threads.instant_view'),
            'preview_panel_label' => (string)__('threads.preview_panel_label'),
            'preview_title' => (string)__('threads.preview_title'),
            'continue_reading_label' => (string)__('feeds.continue_reading'),
            'items' => $items,
            'preview_item' => $items[0] ?? null,
        ]);
    }

    public function render(array $props = [], array $slots = []): string
    {
        $context = $this->resolveContext($props, $slots);
        if (empty($context['items'])) {
            return '';
        }
        return $this->renderView('theme.default.block.forum.workspace_portal', $context);
    }
}
