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
            : (string)($slots['postbitOrientation'] ?? 'vertical');

        $orientation = in_array($orientation, ['horizontal', 'vertical'], true) ? $orientation : 'vertical';
        $config = (array)($slots['postbitConfig'] ?? []);
        $allowOverride = !isset($config['user_override_allowed']) || in_array($config['user_override_allowed'], [true, 1, '1'], true);
        $allowOverrideAttr = $allowOverride ? 'true' : 'false';
        $preferenceKey = (string)($slots['postbitPreferenceKey'] ?? '');

        $solutionAlertHtml = '';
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
            $solSnippet = mb_strlen($cleanText, 'UTF-8') > $limit
                ? mb_substr($cleanText, 0, $limit, 'UTF-8') . '…'
                : $cleanText;

            $alertComp = new \App\View\Components\AlertComponent();
            $solutionAlertHtml = $alertComp->render([
                'variant' => 'success',
                'icon' => 'fa-solid fa-circle-check',
                'title' => (string)__('threads.solved_notice_title'),
                'message' => $solSnippet,
                'secondaryText' => $rawAuthor !== '' ? $rawAuthor : null,
                'actions' => [
                    [
                        'label' => (string)__('threads.jump_to_solution'),
                        'url' => $solUrl,
                        'class' => 'btn btn--sm btn--outline text-emerald-400 border-emerald-500/30 hover:bg-emerald-500/20',
                        'icon' => 'fa-solid fa-arrow-right',
                    ],
                ],
                'motion' => true,
                'dismissible' => false,
            ]);
        }

        $page = max(1, (int)($slots['pagination']['page'] ?? 1));
        $perPage = max(1, (int)($slots['pagination']['perPage'] ?? 20));
        $startIndex = (($page - 1) * $perPage) + 1;

        $postItemsHtml = [];
        foreach ($posts as $idx => $post) {
            $currentPostIndex = $startIndex + $idx;
            $postData = array_merge($slots, [
                'post' => $post,
                'postIndex' => $currentPostIndex,
                'postbitOrientation' => $orientation,
                'postbitConfig' => (array)($slots['postbitConfig'] ?? []),
            ]);

            if (function_exists('render_partial')) {
                $postItemsHtml[] = render_partial('postbit', $postData);
            }
        }

        $pagination = null;
        if (isset($slots['pagination']) && (int)($slots['pagination']['totalPages'] ?? 1) > 1) {
            $curPage = (int)$slots['pagination']['page'];
            $totalPages = (int)$slots['pagination']['totalPages'];
            $tId = is_object($thread) ? (int)($thread->id ?? 0) : (int)($thread['id'] ?? 0);
            $baseUrl = (string)($slots['threadUrl'] ?? (function_exists('thread_url') ? thread_url($thread) : route('threads.show', ['id' => $tId])));

            $items = [];
            for ($pNum = 1; $pNum <= $totalPages; $pNum++) {
                if ($pNum === 1 || $pNum === $totalPages || abs($pNum - $curPage) <= 2) {
                    $items[] = [
                        'type' => 'page',
                        'page' => $pNum,
                        'url' => "{$baseUrl}?page={$pNum}",
                        'active_class' => $pNum === $curPage ? 'btn--primary' : 'btn--outline',
                    ];
                } elseif (abs($pNum - $curPage) === 3) {
                    $items[] = ['type' => 'ellipsis'];
                }
            }

            $pagination = [
                'nav_label' => (string)__('admin.nav.topics'),
                'prev_url' => $curPage > 1 ? "{$baseUrl}?page=" . ($curPage - 1) : '',
                'prev_label' => (string)__('messages.previous'),
                'next_url' => $curPage < $totalPages ? "{$baseUrl}?page=" . ($curPage + 1) : '',
                'next_label' => (string)__('messages.next'),
                'items' => $items,
            ];
        }

        return $this->renderView('theme.default.block.forum.post_list', [
            'orientation' => $orientation,
            'preference_key' => $preferenceKey,
            'allow_override_attr' => $allowOverrideAttr,
            'solution_alert_html' => $solutionAlertHtml,
            'jump_to_unread_url' => !empty($slots['jumpToUnreadUrl']) ? (string)$slots['jumpToUnreadUrl'] : '',
            'jump_unread_text' => (string)__('theme.read_position.jump_to_unread'),
            'post_items_html' => $postItemsHtml,
            'pagination' => $pagination,
        ]);
    }
}
