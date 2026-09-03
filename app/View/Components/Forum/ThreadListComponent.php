<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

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
            'title' => __('components.forum.thread_list'),
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'limit' => 'number',
            'category_id' => 'number',
            'title' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $title = $this->sanitize($p['title']);
        $threads = $slots['threads'] ?? [];
        $page = max(1, (int)($slots['thread_page'] ?? 1));
        $hasMore = (bool)($slots['has_more_threads'] ?? false);
        $noThreadsMsg = __('components.forum.no_threads');

        $html = "<div class='card mb-6'>
            <h2 class='text-2xl mb-4'>{$title}</h2>";

        if (empty($threads)) {
            $html .= "<p class='text-muted'>{$noThreadsMsg}</p>";
        } else {
            $html .= "<div class='flex flex--col gap--sm'>";
            foreach ($threads as $thread) {
                $threadTitle = $this->sanitize($thread->title ?? '');
                $threadId = (int)($thread->id ?? 0);
                $views = (int)($thread->views ?? 0);
                $viewsText = __('components.forum.views');
                $createdAt = $this->sanitize((string)($thread->created_at ?? ''));

                $threadUrl = function_exists('route') ? route('threads.show', ['id' => $threadId]) : site_url('/thread/' . $threadId);

                $html .= "<div class='card card--hoverable p-4 flex justify--between items--center'>
                    <div>
                        <h3 class='text-lg mb-1'>
                            <a href='{$threadUrl}' class='text-primary'>{$threadTitle}</a>
                        </h3>
                        <span class='text-xs text-dim'>{$createdAt}</span>
                    </div>
                    <span class='badge badge--primary'>{$viewsText}: {$views}</span>
                </div>";
            }
            if ($hasMore) {
                $nextPage = $page + 1;
                $url = function_exists('route') ? route('forum.index') . '?page=' . $nextPage : '/?page=' . $nextPage;
                $html .= "<div class='py-3 text-center text-xs text-muted' hx-get='{$url}' hx-trigger='revealed' hx-swap='outerHTML' hx-indicator='this' aria-live='polite'><span class='htmx-indicator'>" . $this->sanitize(__('messages.loading')) . "</span></div>";
            }
            $html .= "</div>";
        }

        $html .= "</div>";
        return $html;
    }
}
