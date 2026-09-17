<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Services\TextPresenter;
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
        $title = !empty($p['title']) ? $this->sanitize((string)$p['title']) : $defaultTitle;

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
        $totalCount = isset($slots['pagination']['total']) ? (int)$slots['pagination']['total'] : count($threads);

        $presentation = (string)($p['presentation'] ?? 'default');
        if ($presentation === 'discussion-index') {
            return $this->renderDiscussionIndex(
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

        $collapseLabel = (string)__('theme.sections.collapse');
        $expandLabel = (string)__('theme.sections.expand');
        $contextKey = $catId > 0 ? "cat_{$catId}" : 'home';
        $storageKey = "collapse_{$contextKey}_{$widgetId}";

        $html = "<section class='panel thread-section forum-card' id='widget-{$widgetId}'>
            <div class='panel__header'>
                <h2 class='panel__title'>
                    <span class='panel__title-icon'>
                        <i class='fa-solid fa-comments'></i>
                    </span>
                    <span>{$title}</span>
                </h2>
                <div class='panel__actions'>
                    <span class='badge badge--secondary'>{$totalCount} {$topicsLabel}</span>
                    <button type='button' class='panel__collapse-btn' data-collapse-target='#{$bodyId}' aria-controls='{$bodyId}' data-collapse-storage='{$storageKey}' aria-expanded='true' aria-label='{$collapseLabel}' data-collapse-expand-label='{$expandLabel}' data-collapse-collapse-label='{$collapseLabel}'>
                        <i class='fa-solid fa-chevron-up panel__collapse-icon'></i>
                    </button>
                </div>
            </div>";

        if (!empty($p['show_filters']) && !empty($prefixes) && $catBaseUrl !== '') {
            $html .= "<div class='filter-toolbar'>";
            $allActive = $selectedPrefixId === 0 ? 'btn--primary' : 'btn--outline';
            $allLabel = sanitize((string)__('notifications.center.filter_all'));
            $html .= "<a href='{$catBaseUrl}' class='btn btn--sm {$allActive}'>{$allLabel}</a>";
            foreach ($prefixes as $pref) {
                $pId = is_object($pref) ? (int)($pref->id ?? 0) : (int)($pref['id'] ?? 0);
                $pName = sanitize(is_object($pref) ? (string)($pref->name ?? '') : (string)($pref['name'] ?? ''));
                $isActive = $selectedPrefixId === $pId ? 'btn--primary' : 'btn--outline';
                $prefixUrl = sanitize($catBaseUrl . '?prefix=' . $pId);
                $html .= "<a href='{$prefixUrl}' class='btn btn--sm {$isActive}'><i class='fa-solid fa-tag mr-1 text-[10px]'></i>{$pName}</a>";
            }
            $html .= "</div>";
        }

        if (empty($threads)) {
            $createFirst = (string)__('theme.empty.create_first_thread');
            $statusCardProps = [
                'variant' => 'info',
                'icon' => 'fa-solid fa-folder-open',
                'title' => $noThreadsMsg,
                'message' => $createFirst,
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

            $cardHtml = function_exists('render_status_card')
                ? render_status_card($statusCardProps)
                : "<p class='text-muted p-6 text-center text-sm'>{$noThreadsMsg}</p>";

            $html .= "<div id='{$bodyId}' class='profile-thread-list w-full p-4'>{$cardHtml}</div>";
        } else {
            $html .= "<div id='{$bodyId}' class='profile-thread-list w-full'>";
            $cardRenderer = new ThreadCardRenderer();
            foreach ($threads as $thread) {
                $html .= $cardRenderer->renderCard($thread);
            }
            $html .= "</div>";
        }

        if (isset($slots['pagination']) && (int)($slots['pagination']['totalPages'] ?? 1) > 1) {
            $curPage = (int)($slots['pagination']['page'] ?? 1);
            $totalPages = (int)($slots['pagination']['totalPages'] ?? 1);
            $queryArgs = [];
            if ($selectedPrefixId > 0) {
                $queryArgs['prefix'] = $selectedPrefixId;
            }
            $navLabel = sanitize((string)__('admin.nav.topics'));
            $prevLabel = sanitize((string)__('messages.previous'));
            $nextLabel = sanitize((string)__('messages.next'));

            $html .= "<nav class='pagination-nav' aria-label='{$navLabel}'>";
            if ($curPage > 1) {
                $prevUrl = sanitize($catBaseUrl . '?' . http_build_query(array_merge($queryArgs, ['page' => $curPage - 1])));
                $html .= "<a href='{$prevUrl}' class='btn btn--sm btn--outline'><i class='fa-solid fa-chevron-left mr-1'></i>{$prevLabel}</a>";
            }
            for ($pNum = 1; $pNum <= $totalPages; $pNum++) {
                if ($pNum === 1 || $pNum === $totalPages || abs($pNum - $curPage) <= 2) {
                    $pUrl = sanitize($catBaseUrl . '?' . http_build_query(array_merge($queryArgs, ['page' => $pNum])));
                    $btnClass = $pNum === $curPage ? 'btn--primary' : 'btn--outline';
                    $html .= "<a href='{$pUrl}' class='btn btn--sm {$btnClass}'>{$pNum}</a>";
                } elseif (abs($pNum - $curPage) === 3) {
                    $html .= "<span class='text-xs text-muted px-1'>&hellip;</span>";
                }
            }
            if ($curPage < $totalPages) {
                $nextUrl = sanitize($catBaseUrl . '?' . http_build_query(array_merge($queryArgs, ['page' => $curPage + 1])));
                $html .= "<a href='{$nextUrl}' class='btn btn--sm btn--outline'>{$nextLabel}<i class='fa-solid fa-chevron-right ml-1'></i></a>";
            }
            $html .= "</nav>";
        }

        if (!empty($slots['has_more_threads'])) {
            $curPage = max(1, (int)($slots['thread_page'] ?? ($slots['pagination']['page'] ?? 1)));
            $nextPage = $curPage + 1;
            $url = $catBaseUrl !== '' ? sanitize($catBaseUrl . '?page=' . $nextPage) : (function_exists('route') ? route('forum.index') . '?page=' . $nextPage : '/?page=' . $nextPage);
            $html .= "<div class='py-3 text-center text-xs text-muted' hx-get='{$url}' hx-trigger='revealed' hx-swap='outerHTML' hx-indicator='this' aria-live='polite'><span class='htmx-indicator'>" . $this->sanitize((string)__('messages.loading')) . "</span></div>";
        }

        $html .= "</section>";
        return $html;
    }

    private function renderDiscussionIndex(
        array $p,
        array $slots,
        array $threads,
        array $prefixes,
        string $widgetId,
        mixed $cat,
        string $catBaseUrl,
        int $selectedPrefixId,
        int $totalCount
    ): string {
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
}
