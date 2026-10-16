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
        $toggleLabel = $this->sanitize((string)__('theme.thread_view.topic_info'));
        $toggleBtnText = $this->sanitize((string)__('theme.thread_view.toggle_topic_info'));

        $html = "<div class='thread-sidebar-wrapper w-full'><div class='thread-sidebar-mobile-header lg:hidden mb-4'><button type='button' class='btn btn--outline w-full flex items-center justify-between py-2.5 px-4 rounded-xl' data-action='toggle-thread-sidebar' aria-expanded='false' aria-controls='thread-sidebar-content' aria-label='{$toggleBtnText}'><span class='inline-flex items-center gap-2 font-semibold text-sm'><i class='fa-solid fa-circle-info text-primary' aria-hidden='true'></i><span>{$toggleLabel}</span></span><i class='fa-solid fa-chevron-down text-xs transition-transform duration-200' data-sidebar-toggle-chevron aria-hidden='true'></i></button></div><div id='thread-sidebar-content' class='thread-sidebar' data-thread-sidebar>";

        if (!empty($p['show_summary'])) {
            $html .= $this->renderTopicSummaryCard($thread, $category, $totalReplies);
        }
        if (!empty($p['show_participants'])) {
            $html .= $this->renderParticipantsCard($thread, $posts, $slots);
        }
        if (!empty($p['show_headings'])) {
            $html .= $this->renderTableOfContentsCard($thread, $posts, $slots);
        }
        if (!empty($p['show_similar'])) {
            $html .= $this->renderSimilarTopicsCard($thread, $category, $slots);
        }
        $html .= "</div></div>";

        return $html;
    }

    private function renderTopicSummaryCard(object|array $thread, object|array|null $category, int $totalReplies): string
    {
        $title = $this->sanitize((string)__('theme.thread_sidebar.topic_summary'));
        $catLabel = $this->sanitize((string)__('theme.thread_sidebar.category'));
        $openedByLabel = $this->sanitize((string)__('theme.thread_sidebar.opened_by'));
        $openedAtLabel = $this->sanitize((string)__('theme.thread_sidebar.opened_at'));
        $repliesLabel = $this->sanitize((string)__('theme.thread_sidebar.replies'));
        $viewsLabel = $this->sanitize((string)__('theme.thread_sidebar.views'));

        $anonFallback = (string)__('threads.anonymous_author');
        $authorName = $this->sanitize(is_object($thread) ? (string)($thread->author_name ?? ($thread->username ?? $anonFallback)) : (string)($thread['author_name'] ?? ($thread['username'] ?? $anonFallback)));
        $authorId = is_object($thread) ? (int)($thread->user_id ?? 0) : (int)($thread['user_id'] ?? 0);
        $authorUrl = ($authorId > 0 && function_exists('route')) ? $this->sanitize(route('user.profile', ['username' => $authorName !== '' ? $authorName : 'user', 'id' => (string)$authorId])) : '#';
        $createdAtRaw = (string)(is_object($thread) ? ($thread->created_at ?? '') : ($thread['created_at'] ?? ''));
        $createdAtFormatted = $this->sanitize($this->formatDisplayDate($createdAtRaw));
        $viewsCount = (int)(is_object($thread) ? ($thread->views ?? 0) : ($thread['views'] ?? 0));

        $categoryName = '';
        $categoryUrl = '#';
        $categoryColor = 'var(--color-primary)';
        if ($category !== null) {
            $catId = is_object($category) ? ($category->id ?? 0) : ($category['id'] ?? 0);
            $rawCategoryName = is_object($category) ? (string)($category->name ?? '') : (string)($category['name'] ?? '');
            $categoryName = $this->sanitize(localized_value($rawCategoryName));
            $categoryColor = $this->sanitize(is_object($category) ? (string)($category->color ?? 'var(--color-primary)') : (string)($category['color'] ?? 'var(--color-primary)'));
            if ($catId > 0 && function_exists('route')) {
                $categoryUrl = $this->sanitize(route('categories.show', ['id' => $catId]));
            }
        }

        $categoryHtml = $categoryName !== '' ? "<a href='{$categoryUrl}' class='sidebar-summary__cat-link' data-cat-color='{$categoryColor}'><span class='sidebar-summary__cat-dot'></span><span>{$categoryName}</span></a>" : "<span class='text-muted'>&mdash;</span>";
        $authorLinkHtml = ($authorId > 0 && $authorUrl !== '#')
            ? "<a href='{$authorUrl}' class='sidebar-summary__author-link'><i class='fa-solid fa-circle-user text-xs mr-1 text-primary' aria-hidden='true'></i><span>{$authorName}</span></a>"
            : "<span class='sidebar-summary__author-link'><i class='fa-solid fa-circle-user text-xs mr-1 text-primary' aria-hidden='true'></i><span>{$authorName}</span></span>";

        return "<div class='sidebar-card sidebar-card--summary'><div class='sidebar-card__header'><i class='fa-solid fa-chart-pie text-brand-400' aria-hidden='true'></i><h3 class='sidebar-card__title'>{$title}</h3></div><div class='sidebar-card__body'><dl class='sidebar-summary__list'><div class='sidebar-summary__item'><dt class='sidebar-summary__key'><i class='fa-regular fa-folder text-xs' aria-hidden='true'></i><span>{$catLabel}</span></dt><dd class='sidebar-summary__val'>{$categoryHtml}</dd></div><div class='sidebar-summary__item'><dt class='sidebar-summary__key'><i class='fa-regular fa-user text-xs' aria-hidden='true'></i><span>{$openedByLabel}</span></dt><dd class='sidebar-summary__val'>{$authorLinkHtml}</dd></div><div class='sidebar-summary__item'><dt class='sidebar-summary__key'><i class='fa-regular fa-calendar-check text-xs' aria-hidden='true'></i><span>{$openedAtLabel}</span></dt><dd class='sidebar-summary__val'><time datetime='{$this->sanitize($createdAtRaw)}'>{$createdAtFormatted}</time></dd></div><div class='sidebar-summary__item'><dt class='sidebar-summary__key'><i class='fa-regular fa-comments text-xs' aria-hidden='true'></i><span>{$repliesLabel}</span></dt><dd class='sidebar-summary__val font-mono font-semibold'>{$totalReplies}</dd></div><div class='sidebar-summary__item'><dt class='sidebar-summary__key'><i class='fa-regular fa-eye text-xs' aria-hidden='true'></i><span>{$viewsLabel}</span></dt><dd class='sidebar-summary__val font-mono font-semibold'>{$viewsCount}</dd></div></dl></div></div>";
    }

    private function renderParticipantsCard(object|array $thread, array $posts, array $slots): string
    {
        $title = $this->sanitize((string)__('theme.thread_sidebar.participants'));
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
            return '';
        }

        $maxVisible = 8;
        $visible = array_slice($participants, 0, $maxVisible, true);
        $overflow = max(0, $totalCount - $maxVisible);

        $avatarsHtml = "<div class='sidebar-participants__grid'>";
        foreach ($visible as $user) {
            $uId = (int)$user['id'];
            $uName = $this->sanitize($user['name']);
            $avatarUrl = (string)$user['avatar'] !== '' ? UploadPathConfig::getAvatarUrl((string)$user['avatar']) : '';
            $profileUrl = ($uId > 0 && function_exists('route')) ? $this->sanitize(route('user.profile', ['username' => $user['name'], 'id' => (string)$uId])) : '#';
            $opBadge = !empty($user['is_op']) ? "<span class='sidebar-participants__op-indicator' title='OP'><i class='fa-solid fa-crown text-[8px]' aria-hidden='true'></i></span>" : '';

            $avatarItemHtml = '';
            if (function_exists('load_partial')) {
                ob_start();
                load_partial('avatar', ['username' => $user['name'], 'avatarUrl' => $avatarUrl, 'userId' => $uId, 'size' => 36, 'loading' => 'lazy', 'class' => 'sidebar-participants__avatar-box']);
                $avatarItemHtml = (string)ob_get_clean();
            } else {
                $initials = AvatarIdentityResolver::resolveInitials($user['name']);
                $paletteIndex = AvatarIdentityResolver::resolvePaletteIndex($user['name'], $uId);
                $avatarItemHtml = "<div class='user-avatar-wrap w-9 h-9 min-w-9 min-h-9 text-xs' data-user-avatar data-avatar-size='36'><div class='user-avatar-fallback avatar-fallback avatar-fallback--palette-{$paletteIndex}' data-avatar-fallback aria-hidden='true'>{$initials}</div></div>";
            }

            $avatarsHtml .= "<a href='{$profileUrl}' class='sidebar-participants__item' title='{$uName}' aria-label='{$uName}' data-user-card-hover data-user-id='{$uId}'>{$avatarItemHtml}{$opBadge}</a>";
        }

        if ($overflow > 0) {
            $avatarsHtml .= "<div class='sidebar-participants__overflow' title='+{$overflow}'>+{$overflow}</div>";
        }
        $avatarsHtml .= "</div>";

        return "<div class='sidebar-card sidebar-card--participants'><div class='sidebar-card__header'><div class='flex items-center gap-2'><i class='fa-solid fa-users text-emerald-400' aria-hidden='true'></i><h3 class='sidebar-card__title'>{$title}</h3></div><span class='sidebar-card__badge'>{$totalCount}</span></div><div class='sidebar-card__body'>{$avatarsHtml}</div></div>";
    }

    private function renderTableOfContentsCard(object|array $thread, array $posts, array $slots): string
    {
        $title = $this->sanitize((string)__('theme.thread_sidebar.topic_headings'));
        $firstMsgText = $this->sanitize((string)__('theme.thread_sidebar.first_message'));
        if (empty($posts)) {
            return '';
        }

        $page = max(1, (int)($slots['pagination']['page'] ?? 1));
        $perPage = max(1, (int)($slots['pagination']['perPage'] ?? 20));
        $startIndex = (($page - 1) * $perPage) + 1;

        $itemsHtml = "<ul class='sidebar-toc__list' role='list' data-toc-list>";
        foreach ($posts as $idx => $post) {
            $isObj = is_object($post);
            $postId = (int)($isObj ? ($post->id ?? 0) : ($post['id'] ?? 0));
            $postNum = $startIndex + $idx;
            $authorName = $this->sanitize(is_object($post) ? (string)($post->author_name ?? ($post->username ?? '')) : (string)($post['author_name'] ?? ($post['username'] ?? '')));
            $itemLabel = $postNum === 1 ? $firstMsgText : ($authorName !== '' ? $authorName : "#{$postNum}");
            $isSolution = !empty($isObj ? ($post->is_solution ?? false) : ($post['is_solution'] ?? false));
            $solIcon = $isSolution ? "<i class='fa-solid fa-check text-emerald-400 text-[10px] ml-1.5' title='Solution'></i>" : '';

            $itemsHtml .= "<li class='sidebar-toc__item' data-toc-post-id='{$postId}'><a href='#post-{$postId}' class='sidebar-toc__link' data-toc-link><span class='sidebar-toc__dot'></span><span class='sidebar-toc__label truncate'>{$itemLabel}</span>{$solIcon}<span class='sidebar-toc__number'>#{$postNum}</span></a></li>";
        }
        $itemsHtml .= "</ul>";

        return "<div class='sidebar-card sidebar-card--toc'><div class='sidebar-card__header'><i class='fa-solid fa-list-ol text-blue-400' aria-hidden='true'></i><h3 class='sidebar-card__title'>{$title}</h3></div><div class='sidebar-card__body'>{$itemsHtml}</div></div>";
    }

    private function renderSimilarTopicsCard(object|array $thread, object|array|null $category, array $slots): string
    {
        $title = $this->sanitize((string)__('theme.thread_sidebar.similar_topics'));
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
        $noSimilarText = $this->sanitize((string)__('theme.thread_sidebar.no_similar'));

        $itemsHtml = '';
        if (!empty($similarTopics)) {
            $itemsHtml .= "<div class='sidebar-similar__list'>";
            foreach (array_slice($similarTopics, 0, 5) as $sim) {
                $isObj = is_object($sim);
                $simId = (int)($isObj ? ($sim->id ?? 0) : ($sim['id'] ?? 0));
                $simTitle = $this->sanitize(localized_value(is_object($sim) ? (string)($sim->title ?? '') : (string)($sim['title'] ?? '')));
                $simReplies = (int)($isObj ? ($sim->reply_count ?? $sim->replies_count ?? 0) : ($sim['reply_count'] ?? $sim['replies_count'] ?? 0));
                $simUrl = function_exists('thread_url') ? thread_url($sim) : (function_exists('route') ? route('threads.show', ['id' => $simId]) : "#thread-{$simId}");

                $itemsHtml .= "<a href='{$this->sanitize($simUrl)}' class='sidebar-similar__item'><div class='sidebar-similar__content'><i class='fa-regular fa-file-lines sidebar-similar__icon' aria-hidden='true'></i><span class='sidebar-similar__text truncate'>{$simTitle}</span></div><span class='sidebar-similar__badge'>{$simReplies}</span></a>";
            }
            $itemsHtml .= "</div>";
        } else {
            $queryAttr = $this->sanitize($tTitle);
            $itemsHtml = "<div class='sidebar-similar__empty' data-similar-topics-async data-query='{$queryAttr}' data-current-id='{$tId}'><p class='text-xs text-muted leading-relaxed'>{$noSimilarText}</p></div>";
        }

        return "<div class='sidebar-card sidebar-card--similar'><div class='sidebar-card__header'><i class='fa-solid fa-layer-group text-amber-400' aria-hidden='true'></i><h3 class='sidebar-card__title'>{$title}</h3></div><div class='sidebar-card__body'>{$itemsHtml}</div></div>";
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
