<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Entities\Thread;
use App\I18n\Translator;
use App\Modules\Forum\Application\Service\ReadMarkingService;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Settings\SettingsSchemaManager;
use App\View\ViewModels\ThreadListItemView;

final class ThreadListEnricher
{
    public static function resolvePerPage(?SettingsSchemaManager $settings, int $default = 20): int
    {
        if ($settings !== null) {
            $configured = $settings->get('threads_per_page');
            if (is_numeric($configured) && (int)$configured > 0) {
                return (int)$configured;
            }
        }
        return $default;
    }

    public static function enrich(
        array $threads,
        Translator $translator,
        ?UserRepositoryInterface $users = null,
        ?ThreadPrefixRepositoryInterface $prefixes = null,
        ?PostRepositoryInterface $posts = null,
        ?CategoryRepositoryInterface $categories = null,
        ?ReadMarkingService $readMarking = null,
        int $viewerUserId = 0
    ): array {
        if (empty($threads)) {
            return [];
        }

        if ($categories === null && function_exists('app') && app()->has(CategoryRepositoryInterface::class)) {
            $categories = app(CategoryRepositoryInterface::class);
        }

        $authorIds = array_values(array_unique(array_filter(array_map(
            static fn (object $t): int => (int)($t->user_id ?? 0),
            $threads
        ))));

        $authorsMap = [];
        if (!empty($authorIds) && $users !== null) {
            $usersList = $users->findBy(['id' => $authorIds]);
            foreach ($usersList as $u) {
                $authorsMap[(int)$u->id] = $u;
            }
        }

        $prefixesList = $prefixes?->findAll() ?? [];
        $prefixesMap = [];
        foreach ($prefixesList as $p) {
            $pId = is_object($p) ? (int)($p->id ?? 0) : (int)($p['id'] ?? 0);
            if ($pId > 0) {
                $prefixesMap[$pId] = $p;
            }
        }

        $categoryIds = array_values(array_unique(array_filter(array_map(
            static fn (object $t): int => (int)($t->category_id ?? 0),
            $threads
        ))));

        $categoriesMap = [];
        if (!empty($categoryIds) && $categories !== null) {
            $catList = $categories->findBy(['id' => $categoryIds]);
            foreach ($catList as $c) {
                $cId = is_object($c) ? (int)($c->id ?? 0) : (int)($c['id'] ?? 0);
                if ($cId > 0) {
                    $categoriesMap[$cId] = $c;
                }
            }
        }

        $threadIds = array_map(static fn (object $t): int => (int)($t->id ?? 0), $threads);
        $nonDenormalizedIds = [];
        foreach ($threads as $t) {
            $tid = (int)($t->id ?? 0);
            if ($tid > 0 && ((empty($t->last_post_id) && empty($t->last_post_username)) || (int)($t->reply_count ?? 0) === 0)) {
                $nonDenormalizedIds[] = $tid;
            }
        }

        $replyCounts = ($posts !== null && !empty($nonDenormalizedIds)) ? $posts->getReplyCountsForThreads($nonDenormalizedIds) : [];
        $lastPosts = ($posts !== null && !empty($nonDenormalizedIds)) ? $posts->getLastPostsForThreads($nonDenormalizedIds) : [];
        $solvedThreadIds = ($posts !== null && !empty($nonDenormalizedIds) && method_exists($posts, 'getSolvedThreadIds'))
            ? $posts->getSolvedThreadIds($nonDenormalizedIds)
            : [];
        $solvedMap = array_fill_keys($solvedThreadIds, true);
        $unreadMap = ($readMarking !== null && $viewerUserId > 0)
            ? $readMarking->getUnreadThreadMap($viewerUserId, $threads)
            : [];

        $adultMap = [];
        if (!empty($threadIds) && class_exists(\App\Core\Container::class) && \App\Core\Container::getInstance()->has(\App\Application\Contracts\EntityStoreInterface::class)) {
            try {
                $store = \App\Core\Container::getInstance()->get(\App\Application\Contracts\EntityStoreInterface::class);
                $records = $store->findBy(\App\Domain\Entities\ThreadAdultContent::class, ['thread_id' => $threadIds]);
                foreach ($records as $rec) {
                    if ((int)$rec->is_adult === 1) {
                        $adultMap[(int)$rec->thread_id] = true;
                    }
                }
            } catch (\Throwable $e) {
                error_log($e->getMessage());
            }
        }

        $views = [];
        foreach ($threads as $t) {
            $tid = (int)($t->id ?? 0);
            $uid = (int)($t->user_id ?? 0);
            $u = $authorsMap[$uid] ?? null;
            $fallbackAuthor = !empty($t->author_name) ? (string)$t->author_name : (!empty($t->username) ? (string)$t->username : $translator->trans('threads.anonymous_author'));
            $authorName = $u !== null ? (string)$u->username : $fallbackAuthor;
            $rawAvatar = $u !== null ? (string)($u->avatar ?? '') : (string)($t->author_avatar ?? $t->avatar ?? '');
            $authorAvatar = \App\Core\UploadPathConfig::getAvatarUrl($rawAvatar);

            $p = $prefixesMap[(int)($t->prefix_id ?? 0)] ?? null;
            $pName = $p !== null ? localized_value((string)($p->name ?? ($p['name'] ?? ''))) : null;
            $pBg = $p !== null ? (string)($p->bg_color ?? ($p['bg_color'] ?? '')) : null;
            $pColor = $p !== null ? (string)($p->text_color ?? ($p['text_color'] ?? '')) : null;

            $replyCount = max((int)($replyCounts[$tid] ?? 0), (int)($t->reply_count ?? $t->posts_count ?? 0));

            $lastPostInfo = $lastPosts[$tid] ?? null;
            $lastPostAuthor = !empty($lastPostInfo['username'])
                ? (string)$lastPostInfo['username']
                : (!empty($t->last_post_username) ? (string)$t->last_post_username : $authorName);
            $lastPostAuthorId = !empty($lastPostInfo['user_id'])
                ? (int)$lastPostInfo['user_id']
                : (!empty($t->last_post_user_id) ? (int)$t->last_post_user_id : $uid);
            $lastPostId = !empty($lastPostInfo['id'])
                ? (int)$lastPostInfo['id']
                : (!empty($t->last_post_id) ? (int)$t->last_post_id : null);
            $updatedAt = !empty($lastPostInfo['created_at'])
                ? (string)$lastPostInfo['created_at']
                : (!empty($t->last_post_at) ? (string)$t->last_post_at : (string)($t->updated_at ?? ($t->created_at ?? '')));

            $cObj = $categoriesMap[(int)($t->category_id ?? 0)] ?? null;
            $catName = $cObj !== null ? localized_value((string)($cObj->name ?? ($cObj['name'] ?? ''))) : null;
            $catSlug = $cObj !== null ? (string)($cObj->slug ?? ($cObj['slug'] ?? '')) : null;

            $views[] = new ThreadListItemView(
                id: $tid,
                title: localized_value((string)($t->title ?? '')),
                slug: (string)($t->slug ?? ''),
                categoryId: (int)($t->category_id ?? 0),
                userId: $uid,
                authorName: $authorName,
                authorAvatar: $authorAvatar,
                replyCount: $replyCount,
                views: (int)($t->views ?? 0),
                prefixId: isset($t->prefix_id) ? (int)$t->prefix_id : null,
                prefixName: $pName,
                prefixBg: $pBg,
                prefixColor: $pColor,
                isPinned: !empty($t->is_pinned),
                isLocked: !empty($t->is_locked),
                isSolved: isset($solvedMap[$tid]) || !empty($t->is_solved) || !empty($t->has_solution),
                createdAt: (string)($t->created_at ?? ''),
                updatedAt: $updatedAt,
                lastPostAuthor: $lastPostAuthor,
                lastPostAuthorId: $lastPostAuthorId,
                categoryName: $catName,
                categorySlug: $catSlug,
                isAdult: !empty($adultMap[$tid]),
                isUnread: !empty($unreadMap[$tid]),
                lastPostId: $lastPostId,
                content: localized_value((string)($t->content ?? ''))
            );
        }

        return $views;
    }
}
