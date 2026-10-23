<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Domain\Enums\ThreadFilterStatus;
use App\Domain\Enums\ThreadSortMode;
use App\Services\DiscussionQueryResult;
use App\View\Components\AbstractComponent;

class ThreadListComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'thread-list';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'message-square';
    }

    public function getDefaultProps(): array
    {
        return [
            'limit' => 10,
            'category_id' => 0,
            'title' => '',
            'exclude_pinned' => false,
            'sort' => 'recent',
            'show_filters' => true,
            'presentation' => 'default',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'limit' => 'number',
            'category_id' => 'number',
            'title' => 'text',
            'exclude_pinned' => 'boolean',
            'sort' => 'select:recent,new,views,oldest',
            'show_filters' => 'boolean',
            'presentation' => 'select:default,discussion-index',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $widgetId = (string)($slots['widget_id'] ?? ($props['widget_id'] ?? uniqid('tl_', false)));
        $bodyId = "threads-section-body-{$widgetId}";

        $defaultTitle = (string)__('components.forum.thread_list');
        $title = !empty($p['title']) ? (string)$p['title'] : $defaultTitle;

        $catId = (int)($p['category_id'] ?? 0);
        if ($catId === 0 && isset($slots['category'])) {
            $catId = (int)($slots['category']->id ?? ($slots['category']['id'] ?? 0));
        }

        if (array_key_exists('threads', $slots)) {
            $threads = is_array($slots['threads']) ? $slots['threads'] : [];
            if (!isset($slots['pagination'])) {
                $limit = isset($p['limit']) ? max(1, (int)$p['limit']) : 10;
                if (count($threads) > $limit) {
                    $threads = array_slice($threads, 0, $limit);
                }
            }
        } else {
            $page = max(1, (int)($slots['pagination']['page'] ?? ($_GET['page'] ?? 1)));
            $limit = max(1, (int)($p['limit'] ?? 10));
            $offset = max(0, (int)($slots['pagination']['offset'] ?? (($page - 1) * $limit)));

            $provider = new \App\View\DataBinding\ThreadDataProvider();
            $params = [
                'limit' => $limit,
                'offset' => $offset,
                'sort' => (string)($p['sort'] ?? 'recent'),
                'enrich' => true,
            ];
            if ($catId > 0) {
                $params['category_id'] = $catId;
            }
            if (!empty($p['exclude_pinned'])) {
                $params['exclude_pinned'] = true;
            }
            if (!empty($slots['selectedPrefixId'])) {
                $params['prefix_id'] = (int)$slots['selectedPrefixId'];
            }
            $threads = $provider->getData($params);
        }

        $prefixes = $slots['prefixes'] ?? [];
        $selectedPrefixId = (int)($slots['selectedPrefixId'] ?? ($_GET['prefix'] ?? 0));

        $cat = $slots['category'] ?? null;
        $catSlug = is_object($cat) ? (string)($cat->slug ?? '') : (string)($cat['slug'] ?? '');
        $catId = is_object($cat) ? (int)($cat->id ?? 0) : (int)($cat['id'] ?? 0);
        $catBaseUrl = function_exists('route') && $catSlug !== ''
            ? route('categories.show', ['slug' => $catSlug, 'id' => (string)$catId])
            : ($catSlug !== '' && function_exists('url') ? route('categories.show', ['slug' => $catSlug]) : '');

        $noThreadsMsg = (string)__('components.forum.no_threads');
        $topicsLabel = (string)__('admin.nav.topics');
        $presentation = (string)($p['presentation'] ?? 'default');
        $totalCount = isset($slots['pagination']['total']) ? (int)$slots['pagination']['total'] : count($threads);
        if ($presentation !== 'discussion-index' && !empty($slots['pinned_threads']) && is_array($slots['pinned_threads']) && empty($slots['selectedStatus'])) {
            $totalCount = max(count($threads), $totalCount - count($slots['pinned_threads']));
        }
        if ($presentation === 'discussion-index') {
            return (new DiscussionIndexRenderer())->render(
                $p,
                $slots,
                $threads,
                $prefixes,
                $widgetId,
                $cat,
                $catBaseUrl,
                $selectedPrefixId,
                $totalCount
            );
        }

        $result = $slots['queryResult'] ?? null;
        if (!($result instanceof DiscussionQueryResult)) {
            $curPage = max(1, (int)($slots['pagination']['page'] ?? ($_GET['page'] ?? 1)));
            $perPage = max(1, (int)($slots['pagination']['perPage'] ?? 20));
            $totalPages = max(1, (int)($slots['pagination']['totalPages'] ?? ceil($totalCount / $perPage)));
            $offset = (int)($slots['pagination']['offset'] ?? (($curPage - 1) * $perPage));

            $result = new DiscussionQueryResult(
                $threads,
                $totalCount,
                $curPage,
                $perPage,
                $totalPages,
                $offset,
                ThreadSortMode::tryFromQuery((string)($slots['selectedSort'] ?? ($_GET['sort'] ?? null))),
                ThreadFilterStatus::tryFromQuery((string)($slots['selectedStatus'] ?? ($_GET['status'] ?? null))),
                $catId > 0 ? $catId : null,
                $selectedPrefixId > 0 ? $selectedPrefixId : null,
                !empty($_GET['unanswered']) && (string)$_GET['unanswered'] === '1',
                !empty($_GET['has_attachments']) && (string)$_GET['has_attachments'] === '1',
                !empty($_GET['mine']) && (string)$_GET['mine'] === '1',
                !empty($_GET['date_from']) ? (string)$_GET['date_from'] : null,
                !empty($_GET['date_to']) ? (string)$_GET['date_to'] : null
            );
        }

        $toolbarHtml = '';
        if (!empty($p['show_filters']) && $catBaseUrl !== '') {
            $toolbarRenderer = new DiscussionToolbarRenderer();
            $toolbarHtml = $toolbarRenderer->render(
                $catBaseUrl,
                $result,
                $prefixes,
                [],
                false,
                false,
                '#thread-list-region',
                $widgetId,
                null,
                null
            );
        }

        $cardsHtml = [];
        $emptyCardHtml = '';
        if (empty($threads)) {
            $statusCardProps = [
                'variant' => 'info',
                'icon' => 'fa-solid fa-folder-open',
                'title' => $noThreadsMsg,
                'message' => (string)__('theme.empty.create_first_thread'),
            ];

            if (function_exists('route')) {
                $createUrl = route('threads.create') . ($catId > 0 ? '?category_id=' . $catId : '');
                $statusCardProps['actions'] = [
                    [
                        'label' => (string)__('threads.create_title'),
                        'url' => $createUrl,
                        'class' => 'btn btn--primary btn--sm',
                        'icon' => 'fa-solid fa-plus',
                    ],
                ];
            }

            $emptyCardHtml = function_exists('render_status_card')
                ? render_status_card($statusCardProps)
                : '';
        } else {
            $cardRenderer = new ThreadCardRenderer();
            foreach ($threads as $thread) {
                $cardsHtml[] = $cardRenderer->renderCard($thread);
            }
        }

        $totalPages = $result->totalPages;
        $curPage = $result->page;
        $pagination = null;
        if ($totalPages > 1) {
            $buildPageUrl = static function (int $pNum) use ($catBaseUrl, $result): string {
                $args = array_merge($result->toQueryParameters(false), ['page' => $pNum]);
                $query = http_build_query($args);
                return $catBaseUrl . (str_contains($catBaseUrl, '?') ? '&' : '?') . $query;
            };

            $items = [];
            for ($pNum = 1; $pNum <= $totalPages; $pNum++) {
                if ($pNum === 1 || $pNum === $totalPages || abs($pNum - $curPage) <= 2) {
                    $items[] = [
                        'type' => 'page',
                        'page' => $pNum,
                        'url' => $buildPageUrl($pNum),
                        'btn_class' => $pNum === $curPage ? 'btn--primary' : 'btn--outline',
                    ];
                } elseif (abs($pNum - $curPage) === 3) {
                    $items[] = ['type' => 'ellipsis'];
                }
            }

            $pagination = [
                'nav_label' => (string)__('admin.nav.topics'),
                'prev_url' => $curPage > 1 ? $buildPageUrl($curPage - 1) : '',
                'prev_label' => (string)__('messages.previous'),
                'next_url' => $curPage < $totalPages ? $buildPageUrl($curPage + 1) : '',
                'next_label' => (string)__('messages.next'),
                'items' => $items,
            ];
        }

        $loadMoreUrl = '';
        if (!empty($slots['has_more_threads'])) {
            $curPage = max(1, (int)($slots['thread_page'] ?? ($slots['pagination']['page'] ?? 1)));
            $nextPage = $curPage + 1;
            $loadMoreUrl = $catBaseUrl !== ''
                ? $catBaseUrl . '?page=' . $nextPage
                : (function_exists('route') ? route('forum.index') . '?page=' . $nextPage : '/?page=' . $nextPage);
        }

        $contextKey = $catId > 0 ? "cat_{$catId}" : 'home';

        return $this->renderView('theme.default.block.forum.thread_list', [
            'widget_id' => $widgetId,
            'body_id' => $bodyId,
            'storage_key' => "collapse_{$contextKey}_{$widgetId}",
            'title' => $title,
            'total_count' => $totalCount,
            'topics_label' => $topicsLabel,
            'collapse_label' => (string)__('theme.sections.collapse'),
            'expand_label' => (string)__('theme.sections.expand'),
            'toolbar_html' => $toolbarHtml,
            'cards_html' => $cardsHtml,
            'empty_card_html' => $emptyCardHtml,
            'pagination' => $pagination,
            'load_more_url' => $loadMoreUrl,
            'loading_text' => (string)__('messages.loading'),
        ]);
    }
}
