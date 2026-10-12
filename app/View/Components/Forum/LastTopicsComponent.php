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
        $title = !empty($p['title']) ? $this->sanitize((string)$p['title']) : $defaultTitle;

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

        $allTopicsUrl = route('threads.index');
        $viewAllLabel = (string)__('components.forum.view_all_topics');
        $topicsCount = count($threads);
        $topicsBadge = (string)$topicsCount;
        $topicsLabel = (string)__('admin.nav.topics');
        $bodyId = "last-topics-body-{$widgetId}";

        $html = "<div class='panel last-topics' id='widget-{$widgetId}'>
            <div class='panel__header'>
                <h2 class='panel__title'>
                    <span class='panel__title-icon'>
                        <i class='fa-solid fa-clock-rotate-left'></i>
                    </span>
                    <span>{$title}</span>
                </h2>
                <div class='panel__actions'>
                    <span class='badge badge--secondary'>{$topicsBadge} {$topicsLabel}</span>
                    <button type='button' class='panel__collapse-btn' data-collapse-target='#{$bodyId}' data-collapse-storage='collapse_{$bodyId}' aria-expanded='true' aria-label='{$title}'>
                        <i class='fa-solid fa-chevron-up panel__collapse-icon'></i>
                    </button>
                </div>
            </div>
            <div id='{$bodyId}' class='last-topics__body'>";

        if ($hasError) {
            $errorMsg = sanitize((string)__('components.forum.load_error'));
            $retryLabel = sanitize((string)__('components.forum.retry'));
            $html .= "<div class='last-topics__error'>
                <p class='last-topics__error-message'>{$errorMsg}</p>
                <a href='{$allTopicsUrl}' class='btn btn--sm btn--outline'>{$retryLabel}</a>
            </div>";
        } elseif (empty($threads)) {
            $emptyTitle = (string)__('components.forum.no_threads');
            $emptyDesc = (string)__('theme.empty.create_first_thread');
            $html .= "<div class='p-3 last-topics__empty'>";
            $html .= render_status_card([
                'variant' => 'info',
                'icon' => 'fa-solid fa-comments',
                'title' => $emptyTitle,
                'message' => $emptyDesc,
            ]);
            $html .= "</div>";
        } else {
            $html .= "<div class='last-topics__list'>";
            foreach ($threads as $t) {
                $tid = (int)($t->id ?? 0);
                $topicTitle = $this->sanitize(localized_value((string)($t->title ?? '')));
                $rawAuthorName = !empty($t->author_name)
                    ? (string)$t->author_name
                    : (!empty($t->username) ? (string)$t->username : (string)__('threads.anonymous_author'));
                $authorName = $this->sanitize($rawAuthorName);
                $authorAvatar = \App\Core\UploadPathConfig::getAvatarUrl((string)($t->author_avatar ?? ($t->avatar ?? '')));
                $initials = mb_strtoupper(mb_substr($authorName !== '' ? $authorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
                $createdAt = substr((string)($t->created_at ?? ''), 0, 10);
                $replyCount = (int)($t->reply_count ?? ($t->posts_count ?? 0));

                $catName = !empty($t->category_name) ? $this->sanitize(localized_value((string)$t->category_name)) : '';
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

                $avatarMarkup = $authorAvatar !== ''
                    ? "<img src='" . sanitize($authorAvatar) . "' alt='{$authorName}' class='last-topics__avatar' />"
                    : "<span class='avatar-fallback avatar-fallback--sm'>{$initials}</span>";

                $categoryMarkup = '';
                if ($catName !== '' && $catUrl !== '') {
                    $categoryMarkup = "<a href='{$catUrl}' class='last-topics__item-category'>{$catName}</a><span class='last-topics__separator'>&bull;</span>";
                }

                $repliesLabel = sanitize((string)__('messages.replies'));

                $html .= "<article class='last-topics__item' data-item-id='{$tid}'>
                    <div class='last-topics__item-avatar'>
                        {$avatarMarkup}
                    </div>
                    <div class='last-topics__item-content'>
                        <h3 class='last-topics__item-title'>
                            <a href='{$threadUrl}'>{$topicTitle}</a>
                        </h3>
                        <div class='last-topics__item-meta'>
                            {$categoryMarkup}
                            <span class='last-topics__item-author'>{$authorName}</span>
                            <span class='last-topics__separator'>&bull;</span>
                            <time class='last-topics__item-time' datetime='{$createdAt}'>{$createdAt}</time>
                        </div>
                    </div>
                    <div class='last-topics__item-replies' title='{$replyCount} {$repliesLabel}'>
                        <i class='fa-regular fa-comment'></i>
                        <span>{$replyCount}</span>
                    </div>
                </article>";
            }
            $html .= "</div>";
        }

        $html .= "<div class='last-topics__footer'>
            <a href='{$allTopicsUrl}' class='last-topics__view-all'>
                <span>{$viewAllLabel}</span>
            </a>
        </div>
    </div>
</div>";

        return $html;
    }
}
