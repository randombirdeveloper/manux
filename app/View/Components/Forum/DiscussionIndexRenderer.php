<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Core\Container;
use App\Domain\Enums\ThreadFilterStatus;
use App\Domain\Enums\ThreadSortMode;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Services\DiscussionQueryResult;
use App\Services\TextPresenter;

class DiscussionIndexRenderer
{
    protected function sanitize(string $value): string
    {
        return TextPresenter::safeText($value);
    }

    public function render(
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
        $pageTitle = !empty($p['title']) ? $this->sanitize((string)$p['title']) : (string)__('theme.discussions.title');
        $topicsCountText = (string)__('theme.discussions.topics_count', ['count' => (string)$totalCount]);
        $discussionBodyId = "threads-discussion-body-{$widgetId}";
        $catIdVal = is_object($cat) ? (int)($cat->id ?? 0) : (int)($cat['id'] ?? 0);
        $contextKey = $catIdVal > 0 ? "cat_{$catIdVal}" : 'threads';
        $storageKey = "collapse_{$contextKey}_{$widgetId}";

        $currentUserId = function_exists('current_user_id') ? (current_user_id() ?? 0) : 0;
        $createRoute = route('threads.create');
        if ($cat !== null) {
            if ($catIdVal > 0) {
                $createRoute .= '?category_id=' . $catIdVal;
            }
        }
        $createUrl = $currentUserId > 0
            ? $createRoute
            : (route('login') . '?return_to=' . urlencode($createRoute));
        $newTopicText = (string)__('theme.discussions.new_topic');

        $baseUrl = $catBaseUrl !== '' ? $catBaseUrl : route('threads.index');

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
                $catIdVal > 0 ? $catIdVal : (isset($_GET['category_id']) && (int)$_GET['category_id'] > 0 ? (int)$_GET['category_id'] : null),
                $selectedPrefixId > 0 ? $selectedPrefixId : (isset($_GET['prefix']) && (int)$_GET['prefix'] > 0 ? (int)$_GET['prefix'] : null),
                !empty($_GET['unanswered']) && (string)$_GET['unanswered'] === '1',
                !empty($_GET['has_attachments']) && (string)$_GET['has_attachments'] === '1',
                !empty($_GET['mine']) && (string)$_GET['mine'] === '1',
                !empty($_GET['date_from']) ? (string)$_GET['date_from'] : null,
                !empty($_GET['date_to']) ? (string)$_GET['date_to'] : null
            );
        }

        $categories = $slots['categories'] ?? [];
        if (empty($categories) && Container::getInstance()->has(CategoryRepositoryInterface::class)) {
            $categories = Container::getInstance()->get(CategoryRepositoryInterface::class)->findAll();
        }

        $showCategorySelect = ($cat === null);

        $toolbarRenderer = new DiscussionToolbarRenderer();
        $toolbarHtml = $toolbarRenderer->render(
            $baseUrl,
            $result,
            $prefixes,
            $categories,
            $showCategorySelect,
            true,
            '#thread-list-region',
            $widgetId,
            $discussionBodyId,
            $storageKey
        );

        $html = "<div id='thread-list-region' class='thread-list-region w-full'>";
        $html .= "<section class='discussion-index-section w-full' id='widget-{$widgetId}'>";

        $html .= "<div class='discussion-header'>
            <div class='discussion-header__left'>
                <div class='discussion-header__icon-box' aria-hidden='true'>
                    <i class='fa-solid fa-comments'></i>
                </div>
                <h1 class='discussion-header__title'>{$pageTitle}</h1>
                <span class='badge badge--secondary discussion-header__count'>{$topicsCountText}</span>
            </div>
            <div class='discussion-header__right'>
                <a href='{$createUrl}' class='btn btn--primary btn--md discussion-header__btn'>
                    <i class='fa-solid fa-plus mr-1'></i><span>{$newTopicText}</span>
                </a>
            </div>
        </div>";

        $html .= $toolbarHtml;

        $html .= "<div class='discussion-panel' id='{$discussionBodyId}'>
            <div class='discussion-list threads-panel--single' data-threads-list>";

        if (empty($threads)) {
            $noThreadsFound = (string)__('messages.no_threads_found');
            $createFirst = (string)__('theme.empty.create_first_thread');
            $html .= "<div class='p-4'>";
            $html .= render_status_card([
                'variant' => 'info',
                'icon' => 'fa-solid fa-folder-open',
                'title' => $noThreadsFound,
                'message' => $createFirst,
                'actions' => [
                    [
                        'label' => $newTopicText,
                        'url' => $createUrl,
                        'class' => 'btn btn--primary btn--sm',
                        'icon' => 'fa-solid fa-plus',
                    ]
                ]
            ]);
            $html .= "</div>";
        } else {
            $rowRenderer = new DiscussionRowRenderer();
            foreach ($threads as $thread) {
                $html .= $rowRenderer->renderRow($thread);
            }
        }

        $html .= "</div></div>";

        $totalPages = $result->totalPages;
        $curPage = $result->page;
        $perPage = $result->perPage;
        $offset = $result->offset;

        if ($totalPages > 1) {
            $from = $totalCount > 0 ? $offset + 1 : 0;
            $to = min($totalCount, $offset + $perPage);

            $rangeText = (string)__('theme.discussions.range_info', [
                'total' => (string)$totalCount,
                'from' => (string)$from,
                'to' => (string)$to,
            ]);

            $buildPageUrl = static function (int $pNum) use ($baseUrl, $result, $showCategorySelect): string {
                $args = array_merge($result->toQueryParameters($showCategorySelect), ['page' => $pNum]);
                $query = http_build_query($args);
                return TextPresenter::safeText($baseUrl . (str_contains($baseUrl, '?') ? '&' : '?') . $query);
            };

            $navLabel = $this->sanitize((string)__('theme.pagination.page'));
            $prevLabel = $this->sanitize((string)__('theme.pagination.previous'));
            $nextLabel = $this->sanitize((string)__('theme.pagination.next'));

            $html .= "<div class='discussion-pagination'>
                <div class='discussion-pagination__range'>{$rangeText}</div>
                <nav class='pagination-nav' aria-label='{$navLabel}'>
                    <ul class='pagination'>";

            if ($curPage > 1) {
                $prevUrl = $buildPageUrl($curPage - 1);
                $html .= "<li class='page-item'><a href='{$prevUrl}' class='page-link' rel='prev' aria-label='{$prevLabel}' hx-get='{$prevUrl}' hx-target='#thread-list-region' hx-swap='outerHTML' hx-push-url='true' data-pagination-nav='true'><i class='fa-solid fa-chevron-left'></i></a></li>";
            } else {
                $html .= "<li class='page-item page-item--disabled' aria-disabled='true'><span class='page-link'><i class='fa-solid fa-chevron-left'></i></span></li>";
            }

            for ($pNum = 1; $pNum <= $totalPages; $pNum++) {
                if ($pNum === 1 || $pNum === $totalPages || abs($pNum - $curPage) <= 2) {
                    $isActive = $pNum === $curPage;
                    $pUrl = $buildPageUrl($pNum);
                    $activeClass = $isActive ? " page-item--active' aria-current='page'" : "'";
                    $html .= "<li class='page-item{$activeClass}><a href='{$pUrl}' class='page-link' hx-get='{$pUrl}' hx-target='#thread-list-region' hx-swap='outerHTML' hx-push-url='true' data-pagination-nav='true'>{$pNum}</a></li>";
                } elseif (abs($pNum - $curPage) === 3) {
                    $html .= "<li class='page-item page-item--disabled' aria-disabled='true'><span class='page-link'>&hellip;</span></li>";
                }
            }

            if ($curPage < $totalPages) {
                $nextUrl = $buildPageUrl($curPage + 1);
                $html .= "<li class='page-item'><a href='{$nextUrl}' class='page-link' rel='next' aria-label='{$nextLabel}' hx-get='{$nextUrl}' hx-target='#thread-list-region' hx-swap='outerHTML' hx-push-url='true' data-pagination-nav='true'><i class='fa-solid fa-chevron-right'></i></a></li>";
            } else {
                $html .= "<li class='page-item page-item--disabled' aria-disabled='true'><span class='page-link'><i class='fa-solid fa-chevron-right'></i></span></li>";
            }

            $html .= "</ul></nav></div>";
        }

        $html .= "</section>";
        $html .= "</div>";

        return $html;
    }
}
