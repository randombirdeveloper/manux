<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Entities\Thread;
use App\Domain\Repositories\UserRepositoryInterface;
use App\I18n\Translator;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface;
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
        ?PostRepositoryInterface $posts = null
    ): array {
        if (empty($threads)) {
            return [];
        }

        $authorIds = array_values(array_unique(array_filter(array_map(
            static fn(object $t): int => (int)($t->user_id ?? 0),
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

        $threadIds = array_map(static fn(object $t): int => (int)($t->id ?? 0), $threads);
        $replyCounts = $posts !== null ? $posts->getReplyCountsForThreads($threadIds) : [];
        $lastPosts = $posts !== null ? $posts->getLastPostsForThreads($threadIds) : [];

        $views = [];
        foreach ($threads as $t) {
            $tid = (int)($t->id ?? 0);
            $uid = (int)($t->user_id ?? 0);
            $u = $authorsMap[$uid] ?? null;
            $authorName = $u !== null ? (string)$u->username : (string)($t->author_name ?? $t->username ?? $translator->trans('admin.common.admin_user'));
            $authorAvatar = $u !== null ? (string)($u->avatar ?? '') : (string)($t->author_avatar ?? $t->avatar ?? '');

            $p = $prefixesMap[(int)($t->prefix_id ?? 0)] ?? null;
            $pName = $p !== null ? (string)($p->name ?? ($p['name'] ?? '')) : null;
            $pBg = $p !== null ? (string)($p->bg_color ?? ($p['bg_color'] ?? '')) : null;
            $pColor = $p !== null ? (string)($p->text_color ?? ($p['text_color'] ?? '')) : null;

            $replyCount = $replyCounts[$tid] ?? (int)($t->reply_count ?? $t->posts_count ?? 0);

            $lastPostInfo = $lastPosts[$tid] ?? null;
            $lastPostAuthor = !empty($lastPostInfo['username']) ? (string)$lastPostInfo['username'] : $authorName;
            $updatedAt = !empty($lastPostInfo['created_at']) ? (string)$lastPostInfo['created_at'] : (string)($t->updated_at ?? ($t->created_at ?? ''));

            $views[] = new ThreadListItemView(
                id: $tid,
                title: (string)($t->title ?? ''),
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
                isSolved: !empty($t->is_solved) || !empty($t->has_solution),
                createdAt: (string)($t->created_at ?? ''),
                updatedAt: $updatedAt,
                lastPostAuthor: $lastPostAuthor
            );
        }

        return $views;
    }
}
