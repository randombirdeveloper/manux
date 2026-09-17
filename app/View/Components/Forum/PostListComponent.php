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

        $orientation = in_array($orientation, ['horizontal', 'vertical'], true) ? $orientation : 'horizontal';
        $config = (array)($slots['postbitConfig'] ?? []);
        $allowOverride = !isset($config['user_override_allowed']) || in_array($config['user_override_allowed'], [true, 1, '1'], true);
        $preferenceKey = sanitize((string)($slots['postbitPreferenceKey'] ?? ''));
        $html = "<div class='thread-posts-flow' data-postbit-list data-orientation='{$orientation}' data-preference-key='{$preferenceKey}'>";
        if ($allowOverride) {
            $label = sanitize((string)__('theme.postbit_layout_label'));
            $html .= "<div class='postbit-layout-toolbar'><span class='postbit-layout-toolbar__label'>{$label}</span><div class='postbit-layout-switch' role='group' aria-label='{$label}' hidden>";
            foreach (['horizontal' => 'columns', 'vertical' => 'bars'] as $mode => $icon) {
                $name = sanitize((string)($mode === 'horizontal' ? __('theme.orientation_horizontal') : __('theme.orientation_vertical')));
                $description = sanitize((string)($mode === 'horizontal' ? __('theme.postbit_side_by_side') : __('theme.postbit_stacked')));
                $pressed = $orientation === $mode ? 'true' : 'false';
                $html .= "<button type='button' class='postbit-layout-switch__button' data-postbit-mode='{$mode}' aria-pressed='{$pressed}' title='{$description}'><i class='fa-solid fa-{$icon}' aria-hidden='true'></i><span>{$name}<small>{$description}</small></span></button>";
            }
            $html .= "</div></div>";
        }

        $alertComp = new \App\View\Components\AlertComponent();

        if (!empty($slots['solutionPost']) && !empty($slots['solutionJumpUrl'])) {
            $sol = $slots['solutionPost'];
            $rawAuthor = (string)($sol->author_name ?? '');
            $solUrl = (string)$slots['solutionJumpUrl'];

            $rawContent = (string)($sol->content ?? '');
            $cleanText = preg_replace('/\[(spoiler|hide|hidden)[^\]]*\].*?\[\/\1\]/is', '', $rawContent);
            $cleanText = strip_tags($cleanText ?? '');
            $cleanText = html_entity_decode($cleanText, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $cleanText = trim((string)preg_replace('/\s+/', ' ', $cleanText));

            $limit = 200;
            if (mb_strlen($cleanText, 'UTF-8') > $limit) {
                $solSnippet = mb_substr($cleanText, 0, $limit, 'UTF-8') . '…';
            } else {
                $solSnippet = $cleanText;
            }

            $jumpText = (string)__('threads.jump_to_solution');
            $solvedTitle = (string)__('threads.solved_notice_title');

            $html .= "<div class='mb-2'>" . $alertComp->render([
                'variant' => 'success',
                'icon' => 'fa-solid fa-circle-check',
                'title' => $solvedTitle,
                'message' => $solSnippet,
                'secondaryText' => $rawAuthor !== '' ? $rawAuthor : null,
                'actions' => [
                    [
                        'label' => $jumpText,
                        'url' => $solUrl,
                        'class' => 'btn btn--sm btn--outline text-emerald-400 border-emerald-500/30 hover:bg-emerald-500/20',
                        'icon' => 'fa-solid fa-arrow-right',
                    ],
                ],
                'motion' => true,
                'dismissible' => false,
            ]) . "</div>";
        }

        if (!empty($slots['jumpToUnreadUrl'])) {
            $jumpUnreadText = sanitize((string)__('theme.read_position.jump_to_unread'));
            $unreadUrl = sanitize((string)$slots['jumpToUnreadUrl']);
            $html .= "<div class='mb-3 flex justify-end'><a href='{$unreadUrl}' class='btn btn--outline btn--sm text-brand-400 border-brand-500/30 hover:bg-brand-500/10'><i class='fa-solid fa-arrow-down mr-1.5' aria-hidden='true'></i>{$jumpUnreadText}</a></div>";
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
                'postbitConfig' => (array)($slots['postbitConfig'] ?? []),
            ]);

            ob_start();
            if (function_exists('load_partial')) {
                load_partial('postbit', $postData);
            }
            $html .= (string)ob_get_clean();
        }

        if (function_exists('load_partial')) {
            ob_start();
            load_partial('user-hover-card', $slots);
            $html .= (string)ob_get_clean();
        }
        $html .= "</div>";

        if (isset($slots['pagination']) && (int)($slots['pagination']['totalPages'] ?? 1) > 1) {
            $curPage = (int)$slots['pagination']['page'];
            $totalPages = (int)$slots['pagination']['totalPages'];
            $tId = is_object($thread) ? (int)($thread->id ?? 0) : (int)($thread['id'] ?? 0);
            $baseUrl = (string)($slots['threadUrl'] ?? (function_exists('thread_url') ? thread_url($thread) : route('threads.show', ['id' => $tId])));

            $html .= "<nav class='flex items-center justify-center gap-2 py-4' aria-label='" . sanitize((string)__('admin.nav.topics')) . "'>";
            if ($curPage > 1) {
                $prevUrl = sanitize("{$baseUrl}?page=" . ($curPage - 1));
                $html .= "<a href='{$prevUrl}' class='btn btn--sm btn--outline'>
                    <i class='fa-solid fa-chevron-left mr-1'></i>" . sanitize((string)__('messages.previous')) . "
                </a>";
            }
            for ($pNum = 1; $pNum <= $totalPages; $pNum++) {
                if ($pNum === 1 || $pNum === $totalPages || abs($pNum - $curPage) <= 2) {
                    $pUrl = sanitize("{$baseUrl}?page={$pNum}");
                    $activeClass = $pNum === $curPage ? 'btn--primary' : 'btn--outline';
                    $html .= "<a href='{$pUrl}' class='btn btn--sm {$activeClass}'>{$pNum}</a>";
                } elseif (abs($pNum - $curPage) === 3) {
                    $html .= "<span class='text-xs text-dark-muted px-1'>&hellip;</span>";
                }
            }
            if ($curPage < $totalPages) {
                $nextUrl = sanitize("{$baseUrl}?page=" . ($curPage + 1));
                $html .= "<a href='{$nextUrl}' class='btn btn--sm btn--outline'>
                    " . sanitize((string)__('messages.next')) . "<i class='fa-solid fa-chevron-right ml-1'></i>
                </a>";
            }
            $html .= "</nav>";
        }

        return $html;
    }
}
