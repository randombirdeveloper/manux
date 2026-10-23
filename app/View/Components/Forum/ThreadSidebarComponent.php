<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Application\Contracts\SimilarTopicFinderInterface;
use App\Core\UploadPathConfig;
use App\View\AvatarIdentityResolver;
use App\View\Components\AbstractComponent;
use Throwable;

final class ThreadSidebarComponent extends AbstractComponent
{
    private ?SimilarTopicFinderInterface $similarTopicFinder;

    public function __construct(?SimilarTopicFinderInterface $similarTopicFinder = null)
    {
        $this->similarTopicFinder = $similarTopicFinder;
    }

    public function getName(): string
    {
        return 'thread-sidebar';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'table-columns';
    }

    public function getDefaultProps(): array
    {
        return [
            'show_summary' => true,
            'show_participants' => true,
            'show_headings' => true,
            'show_similar' => true,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'show_summary' => 'boolean',
            'show_participants' => 'boolean',
            'show_headings' => 'boolean',
            'show_similar' => 'boolean',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $thread = $slots['thread'] ?? null;
        if ($thread === null) {
            return '';
        }

        $p = $this->mergeProps($props);
        $posts = (array)($slots['posts'] ?? []);
        $category = $slots['category'] ?? null;
        $totalReplies = (int)($slots['totalReplies'] ?? (is_object($thread) ? ($thread->reply_count ?? 0) : ($thread['reply_count'] ?? 0)));

        return $this->renderView('theme.default.block.forum.thread_sidebar', [
            'toggle_label' => (string)__('theme.thread_view.topic_info'),
            'toggle_btn_text' => (string)__('theme.thread_view.toggle_topic_info'),
            'summary' => !empty($p['show_summary']) ? $this->buildTopicSummary($thread, $category, $totalReplies) : null,
            'participants' => !empty($p['show_participants']) ? $this->buildParticipants($thread, $posts, $slots) : null,
            'toc' => !empty($p['show_headings']) ? $this->buildTableOfContents($posts, $slots) : null,
            'similar' => !empty($p['show_similar']) ? $this->buildSimilarTopics($thread, $slots) : null,
        ]);
    }

    private function buildTopicSummary(object|array $thread, object|array|null $category, int $totalReplies): array
    {
        $anonFallback = (string)__('threads.anonymous_author');
        $authorName = is_object($thread) ? (string)($thread->author_name ?? ($thread->username ?? $anonFallback)) : (string)($thread['author_name'] ?? ($thread['username'] ?? $anonFallback));
        $authorId = is_object($thread) ? (int)($thread->user_id ?? 0) : (int)($thread['user_id'] ?? 0);
        $authorUrl = ($authorId > 0 && function_exists('route')) ? route('user.profile', ['username' => $authorName !== '' ? $authorName : 'user', 'id' => (string)$authorId]) : '#';
        $createdAtRaw = (string)(is_object($thread) ? ($thread->created_at ?? '') : ($thread['created_at'] ?? ''));

        $categoryName = '';
        $categoryUrl = '#';
        $categoryColor = 'var(--color-primary)';
        if ($category !== null) {
            $catId = is_object($category) ? ($category->id ?? 0) : ($category['id'] ?? 0);
            $rawCategoryName = is_object($category) ? (string)($category->name ?? '') : (string)($category['name'] ?? '');
            $categoryName = localized_value($rawCategoryName);
            $categoryColor = is_object($category) ? (string)($category->color ?? 'var(--color-primary)') : (string)($category['color'] ?? 'var(--color-primary)');
            if ($catId > 0 && function_exists('route')) {
                $categoryUrl = route('categories.show', ['id' => $catId]);
            }
        }

        return [
            'title' => (string)__('theme.thread_sidebar.topic_summary'),
            'cat_label' => (string)__('theme.thread_sidebar.category'),
            'opened_by_label' => (string)__('theme.thread_sidebar.opened_by'),
            'opened_at_label' => (string)__('theme.thread_sidebar.opened_at'),
            'replies_label' => (string)__('theme.thread_sidebar.replies'),
            'views_label' => (string)__('theme.thread_sidebar.views'),
            'category_name' => $categoryName,
            'category_url' => $categoryUrl,
            'category_color' => $categoryColor,
            'author_id' => $authorId,
            'author_url' => $authorUrl,
            'author_name' => $authorName,
            'created_at_raw' => $createdAtRaw,
            'created_at_formatted' => $this->formatDisplayDate($createdAtRaw),
            'total_replies' => $totalReplies,
            'views_count' => (int)(is_object($thread) ? ($thread->views ?? 0) : ($thread['views'] ?? 0)),
        ];
    }

    private function buildParticipants(object|array $thread, array $posts, array $slots): ?array
    {
        $participants = [];
        $anonFallback = (string)__('threads.anonymous_author');
        $tAuthorId = is_object($thread) ? (int)($thread->user_id ?? 0) : (int)($thread['user_id'] ?? 0);
        $tAuthorName = is_object($thread) ? (string)($thread->author_name ?? ($thread->username ?? $anonFallback)) : (string)($thread['author_name'] ?? ($thread['username'] ?? $anonFallback));
        $tAuthorAvatar = is_object($thread) ? (string)($thread->author_avatar ?? ($thread->avatar ?? '')) : (string)($thread['author_avatar'] ?? ($thread['avatar'] ?? ''));

        if ($tAuthorId > 0) {
            $participants[$tAuthorId] = ['id' => $tAuthorId, 'name' => $tAuthorName, 'avatar' => $tAuthorAvatar, 'is_op' => true];
        }

        $authorsMap = (array)($slots['authorsMap'] ?? []);
        foreach ($posts as $post) {
            $isObj = is_object($post);
            $userId = (int)($isObj ? ($post->user_id ?? 0) : ($post['user_id'] ?? 0));
            if ($userId <= 0 || isset($participants[$userId])) {
                continue;
            }
            $pName = (string)($isObj ? ($post->author_name ?? ($post->username ?? '')) : ($post['author_name'] ?? ($post['username'] ?? '')));
            $pAvatar = (string)($isObj ? ($post->author_avatar ?? ($post->avatar ?? '')) : ($post['author_avatar'] ?? ($post['avatar'] ?? '')));
            if (isset($authorsMap[$userId]) && $authorsMap[$userId]) {
                $pName = $pName !== '' ? $pName : (string)($authorsMap[$userId]->username ?? '');
                $pAvatar = $pAvatar !== '' ? $pAvatar : (string)($authorsMap[$userId]->avatar ?? '');
            }
            $participants[$userId] = ['id' => $userId, 'name' => $pName !== '' ? $pName : $anonFallback, 'avatar' => $pAvatar, 'is_op' => $userId === $tAuthorId];
        }

        $totalCount = count($participants);
        if ($totalCount === 0) {
            return null;
        }

        $maxVisible = 8;
        $visible = array_slice($participants, 0, $maxVisible, true);
        $items = [];
        foreach ($visible as $user) {
            $uId = (int)$user['id'];
            $avatarUrl = (string)$user['avatar'] !== '' ? UploadPathConfig::getAvatarUrl((string)$user['avatar']) : '';
            $profileUrl = ($uId > 0 && function_exists('route')) ? route('user.profile', ['username' => $user['name'], 'id' => (string)$uId]) : '#';

            if (function_exists('render_partial')) {
                $avatarItemHtml = render_partial('avatar', ['username' => $user['name'], 'avatarUrl' => $avatarUrl, 'userId' => $uId, 'size' => 36, 'loading' => 'lazy', 'class' => 'sidebar-participants__avatar-box']);
            } else {
                $initials = AvatarIdentityResolver::resolveInitials($user['name']);
                $paletteIndex = AvatarIdentityResolver::resolvePaletteIndex($user['name'], $uId);
                $avatarItemHtml = "<div class='user-avatar-wrap w-9 h-9 min-w-9 min-h-9 text-xs' data-user-avatar data-avatar-size='36'><div class='user-avatar-fallback avatar-fallback avatar-fallback--palette-{$paletteIndex}' data-avatar-fallback aria-hidden='true'>{$initials}</div></div>";
            }

            $items[] = [
                'id' => $uId,
                'name' => (string)$user['name'],
                'profile_url' => $profileUrl,
                'avatar_html' => $avatarItemHtml,
                'is_op' => !empty($user['is_op']),
            ];
        }

        return [
            'title' => (string)__('theme.thread_sidebar.participants'),
            'total_count' => $totalCount,
            'overflow' => max(0, $totalCount - $maxVisible),
            'op_title' => 'OP',
            'items' => $items,
        ];
    }

    private function buildTableOfContents(array $posts, array $slots): ?array
    {
        if (empty($posts)) {
            return null;
        }

        $firstMsgText = (string)__('theme.thread_sidebar.first_message');
        $page = max(1, (int)($slots['pagination']['page'] ?? 1));
        $perPage = max(1, (int)($slots['pagination']['perPage'] ?? 20));
        $startIndex = (($page - 1) * $perPage) + 1;

        $items = [];
        foreach ($posts as $idx => $post) {
            $isObj = is_object($post);
            $postId = (int)($isObj ? ($post->id ?? 0) : ($post['id'] ?? 0));
            $postNum = $startIndex + $idx;
            $authorName = is_object($post) ? (string)($post->author_name ?? ($post->username ?? '')) : (string)($post['author_name'] ?? ($post['username'] ?? ''));

            $items[] = [
                'post_id' => $postId,
                'post_num' => $postNum,
                'label' => $postNum === 1 ? $firstMsgText : ($authorName !== '' ? $authorName : "#{$postNum}"),
                'is_solution' => !empty($isObj ? ($post->is_solution ?? false) : ($post['is_solution'] ?? false)),
            ];
        }

        return [
            'title' => (string)__('theme.thread_sidebar.topic_headings'),
            'solution_title' => (string)__('threads.solution_badge'),
            'items' => $items,
        ];
    }

    private function buildSimilarTopics(object|array $thread, array $slots): array
    {
        $similarTopics = $slots['similarTopics'] ?? $slots['relatedThreads'] ?? null;
        $tTitle = localized_value(is_object($thread) ? (string)($thread->title ?? '') : (string)($thread['title'] ?? ''));
        $tId = is_object($thread) ? (int)($thread->id ?? 0) : (int)($thread['id'] ?? 0);

        if ($similarTopics === null && $tTitle !== '' && $this->similarTopicFinder !== null) {
            try {
                $found = $this->similarTopicFinder->findSimilar($tTitle, 5);
                $similarTopics = array_filter($found, static fn ($t): bool => (int)($t['id'] ?? $t->id ?? 0) !== $tId);
            } catch (Throwable) {
                $similarTopics = [];
            }
        }

        $similarTopics = is_array($similarTopics) ? $similarTopics : [];
        $items = [];
        foreach (array_slice($similarTopics, 0, 5) as $sim) {
            $isObj = is_object($sim);
            $simId = (int)($isObj ? ($sim->id ?? 0) : ($sim['id'] ?? 0));
            $items[] = [
                'url' => function_exists('thread_url') ? thread_url($sim) : (function_exists('route') ? route('threads.show', ['id' => $simId]) : "#thread-{$simId}"),
                'title' => localized_value($isObj ? (string)($sim->title ?? '') : (string)($sim['title'] ?? '')),
                'replies' => (int)($isObj ? ($sim->reply_count ?? $sim->replies_count ?? 0) : ($sim['reply_count'] ?? $sim['replies_count'] ?? 0)),
            ];
        }

        return [
            'title' => (string)__('theme.thread_sidebar.similar_topics'),
            'no_similar_text' => (string)__('theme.thread_sidebar.no_similar'),
            'query_attr' => $tTitle,
            'thread_id' => $tId,
            'items' => $items,
        ];
    }

    private function formatDisplayDate(string $rawDate): string
    {
        if ($rawDate === '') {
            return '';
        }
        if (function_exists('format_localized_date')) {
            return format_localized_date($rawDate);
        }
        return substr($rawDate, 0, 16);
    }
}
