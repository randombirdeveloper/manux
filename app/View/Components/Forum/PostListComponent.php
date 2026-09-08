<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;

final class PostListComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'post-list';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'list-ul';
    }

    public function getDefaultProps(): array
    {
        return [
            'postbit_orientation' => 'inherit',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'postbit_orientation' => 'select:inherit,horizontal,vertical',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $posts = $slots['posts'] ?? [];
        $thread = $slots['thread'] ?? (object)['id' => 0, 'title' => ''];
        if (empty($posts) && !isset($slots['thread'])) {
            return '';
        }

        $p = $this->mergeProps($props);
        $orientation = $p['postbit_orientation'] !== 'inherit'
            ? (string)$p['postbit_orientation']
            : (string)($slots['postbitOrientation'] ?? 'horizontal');

        $html = "<div class='thread-posts-flow flex flex-col gap-5 w-full mb-6'>";

        if (!empty($slots['solutionPost']) && !empty($slots['solutionJumpUrl'])) {
            $sol = $slots['solutionPost'];
            $solAuthor = htmlspecialchars((string)($sol->author_name ?? ''));
            $solUrl = htmlspecialchars((string)$slots['solutionJumpUrl']);
            $solSnippet = htmlspecialchars(mb_substr(strip_tags((string)($sol->content ?? '')), 0, 160));
            $solutionBadge = (string)__('threads.solution_badge');
            $jumpText = (string)__('threads.jump_to_solution');

            $html .= "<div class='solution-banner bg-emerald-500/10 border border-emerald-500/30 rounded-2xl p-5 shadow-lg flex items-center justify-between gap-4 flex-wrap'>
                <div class='flex items-center gap-3.5 min-w-0'>
                    <div class='w-10 h-10 rounded-xl bg-emerald-500/20 border border-emerald-500/30 flex items-center justify-center text-emerald-400 text-lg shrink-0'>
                        <i class='fa-solid fa-check'></i>
                    </div>
                    <div class='min-w-0'>
                        <span class='badge badge--success text-[10px] font-bold'>{$solutionBadge}</span>
                        <p class='text-sm text-white/90 mt-1 mb-0 font-medium truncate'>{$solSnippet} &hellip;</p>
                        <span class='text-xs text-dark-muted'>{$solAuthor}</span>
                    </div>
                </div>
                <a href='{$solUrl}' class='btn btn--sm btn--outline text-emerald-400 border-emerald-500/30 hover:bg-emerald-500/20 shrink-0'>
                    {$jumpText} <i class='fa-solid fa-arrow-down ml-1 text-xs'></i>
                </a>
            </div>";
        }

        $postIndex = 1;
        $page = max(1, (int)($slots['pagination']['page'] ?? 1));
        $perPage = max(1, (int)($slots['pagination']['perPage'] ?? 20));
        $startIndex = (($page - 1) * $perPage) + 1;

        foreach ($posts as $idx => $post) {
            $currentPostIndex = $startIndex + $idx;
            $postData = array_merge($slots, [
                'post' => $post,
                'postIndex' => $currentPostIndex,
                'postbitOrientation' => $orientation,
            ]);

            ob_start();
            if (function_exists('load_partial')) {
                load_partial('postbit', $postData);
            }
            $html .= (string)ob_get_clean();
        }

        $html .= "</div>";

        if (isset($slots['pagination']) && (int)($slots['pagination']['totalPages'] ?? 1) > 1) {
            $curPage = (int)$slots['pagination']['page'];
            $totalPages = (int)$slots['pagination']['totalPages'];
            $tId = is_object($thread) ? (int)($thread->id ?? 0) : (int)($thread['id'] ?? 0);
            $baseUrl = function_exists('route') ? route('threads.show', ['id' => $tId]) : "/threads/{$tId}";

            $html .= "<nav class='flex items-center justify-center gap-2 py-4' aria-label='" . htmlspecialchars((string)__('admin.nav.topics')) . "'>";
            if ($curPage > 1) {
                $prevUrl = htmlspecialchars("{$baseUrl}?page=" . ($curPage - 1));
                $html .= "<a href='{$prevUrl}' class='btn btn--sm btn--outline'>
                    <i class='fa-solid fa-chevron-left mr-1'></i>" . htmlspecialchars((string)__('messages.previous')) . "
                </a>";
            }
            for ($pNum = 1; $pNum <= $totalPages; $pNum++) {
                if ($pNum === 1 || $pNum === $totalPages || abs($pNum - $curPage) <= 2) {
                    $pUrl = htmlspecialchars("{$baseUrl}?page={$pNum}");
                    $activeClass = $pNum === $curPage ? 'btn--primary' : 'btn--outline';
                    $html .= "<a href='{$pUrl}' class='btn btn--sm {$activeClass}'>{$pNum}</a>";
                } elseif (abs($pNum - $curPage) === 3) {
                    $html .= "<span class='text-xs text-dark-muted px-1'>&hellip;</span>";
                }
            }
            if ($curPage < $totalPages) {
                $nextUrl = htmlspecialchars("{$baseUrl}?page=" . ($curPage + 1));
                $html .= "<a href='{$nextUrl}' class='btn btn--sm btn--outline'>
                    " . htmlspecialchars((string)__('messages.next')) . "<i class='fa-solid fa-chevron-right ml-1'></i>
                </a>";
            }
            $html .= "</nav>";
        }

        return $html;
    }
}
