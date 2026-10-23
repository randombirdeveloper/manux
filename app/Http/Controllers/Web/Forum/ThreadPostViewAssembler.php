<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Forum;

use App\Domain\Enums\UserRole;
use App\Domain\Entities\Thread;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Services\PostPageResolver;
use App\Services\PostbitAuthorStatsEnricher;
use App\Settings\SettingsSchemaManager;
use App\View\ViewModels\PostViewItem;

final class ThreadPostViewAssembler
{
    private PostbitAuthorStatsEnricher $statsEnricher;

    public function __construct(PostbitAuthorStatsEnricher $statsEnricher = new PostbitAuthorStatsEnricher())
    {
        $this->statsEnricher = $statsEnricher;
    }

    public function buildAuthorsMap(?UserRepositoryInterface $users, array $posts, int $threadUserId): array
    {
        if ($users === null) {
            return [];
        }

        $authorIds = array_values(array_unique(array_filter(array_map(static fn (object $p): int => (int)($p->user_id ?? 0), $posts))));
        if (!in_array($threadUserId, $authorIds, true)) {
            $authorIds[] = $threadUserId;
        }

        $authorsMap = [];
        $usersList = $users->findBy(['id' => $authorIds]);
        foreach ($usersList as $u) {
            $authorsMap[(int)$u->id] = $u;
        }

        return $authorsMap;
    }

    public function buildPostViews(array $posts, array $authorsMap, int $threadId, string $anonFallback): array
    {
        $authorIds = array_values(array_unique(array_filter(array_map(static fn (object $p): int => (int)($p->user_id ?? 0), $posts))));
        $viewerUserId = (int)(current_user_id() ?? 0);
        $roleId = $viewerUserId > 0 ? (int)($_SESSION['role_id'] ?? UserRole::MEMBER->value) : UserRole::GUEST->value;
        $hasBypass = $viewerUserId > 0 && in_array($roleId, [UserRole::SUPER_ADMIN->value, UserRole::ADMIN->value], true);
        $statsMap = $this->statsEnricher->enrichBatch($authorIds, $viewerUserId, $hasBypass);

        $postViews = [];
        foreach ($posts as $post) {
            $uid = (int)($post->user_id ?? 0);
            $u = $authorsMap[$uid] ?? null;
            $authorName = $u !== null ? (string)$u->username : (string)($post->author_name ?? $post->username ?? $anonFallback);
            $rawAuthorAvatar = $u !== null ? (string)($u->avatar ?? '') : (string)($post->author_avatar ?? $post->avatar ?? '');
            $authorAvatar = \App\Core\UploadPathConfig::getAvatarUrl($rawAuthorAvatar);
            $roleName = $u !== null ? (string)($u->role ?? '') : (string)($post->role_name ?? '');
            $customTitle = $u !== null ? (string)($u->custom_title ?? '') : (string)($post->custom_title ?? '');
            $authorStats = $statsMap[$uid] ?? [];
            $authorPostsCount = (int)($authorStats['posts_count'] ?? 0) > 0
                ? (int)$authorStats['posts_count']
                : ($u !== null ? (int)($u->post_count ?? 1) : (int)($post->author_posts_count ?? 1));
            $authorJoined = $u !== null ? (string)($u->created_at ?? '') : (string)($post->author_joined ?? '');
            $authorReputation = $u !== null ? (int)($u->reputation ?? 0) : (int)($post->author_reputation ?? 0);
            $isOnline = $u !== null ? !empty($u->is_online) : false;

            $postViews[] = new PostViewItem(
                id: (int)$post->id,
                threadId: (int)($post->thread_id ?? $threadId),
                userId: $uid,
                authorName: $authorName,
                authorAvatar: $authorAvatar,
                roleName: $roleName,
                customTitle: $customTitle,
                authorPostsCount: $authorPostsCount,
                authorJoined: $authorJoined,
                authorReputation: $authorReputation,
                isOnline: $isOnline,
                createdAt: (string)($post->created_at ?? ''),
                isSolution: !empty($post->is_solution),
                content: localized_value((string)($post->content ?? '')),
                signature: (string)($post->signature ?? ($u->signature ?? '')),
                authorStats: $authorStats
            );
        }

        return $postViews;
    }

    public function buildSolutionPost(
        ?PostRepositoryInterface $posts,
        ?SettingsSchemaManager $settings,
        ?UserRepositoryInterface $users,
        array $authorsMap,
        Thread $thread,
        int $perPage,
        string $anonFallback
    ): array {
        $id = (int)$thread->id;
        $solutionPosts = $posts?->findBy(['thread_id' => $id, 'is_solution' => 1], [], 1) ?? [];
        if (empty($solutionPosts)) {
            return [null, null];
        }

        $solutionPostRaw = $solutionPosts[0];
        $solId = is_object($solutionPostRaw) && isset($solutionPostRaw->id) ? (int)$solutionPostRaw->id : 0;
        if ($solId <= 0) {
            return [null, null];
        }

        $solPage = PostPageResolver::resolvePageForPost($id, $solId, $posts, $settings, $perPage);
        $solutionJumpUrl = function_exists('thread_url')
            ? thread_url($thread, ['page' => $solPage], 'post-' . $solId)
            : (route('threads.show', ['id' => $id]) . '?page=' . $solPage . '#post-' . $solId);

        $solUserId = (int)($solutionPostRaw->user_id ?? 0);
        $solAuthor = $authorsMap[$solUserId] ?? ($users?->find($solUserId));
        $solAuthorName = $solAuthor !== null ? (string)$solAuthor->username : $anonFallback;
        $solAuthorAvatar = $solAuthor !== null ? (string)($solAuthor->avatar ?? '') : '';

        $solutionPost = (object)[
            'id' => $solId,
            'thread_id' => $id,
            'user_id' => $solUserId,
            'author_name' => $solAuthorName,
            'author_avatar' => $solAuthorAvatar,
            'content' => (string)($solutionPostRaw->content ?? ''),
            'created_at' => (string)($solutionPostRaw->created_at ?? ''),
            'is_solution' => true,
        ];

        return [$solutionPost, $solutionJumpUrl];
    }

    public function enrichThreadAuthor(Thread $thread, array $authorsMap): void
    {
        $threadAuthorObj = $authorsMap[(int)$thread->user_id] ?? null;
        if ($threadAuthorObj !== null) {
            $thread->author_name = (string)$threadAuthorObj->username;
            $thread->author_avatar = (string)($threadAuthorObj->avatar ?? '');
            $thread->role_name = (string)($threadAuthorObj->role ?? '');
        }
    }

    public function resolveJumpToUnreadUrl(
        ?PostRepositoryInterface $posts,
        ?SettingsSchemaManager $settings,
        ?int $userId,
        bool $hasReadPositions,
        int $threadId,
        ?int $lastReadPostId,
        int $totalPosts,
        int $perPage,
        string $threadUrl
    ): ?string {
        if ($userId === null || $userId <= 0 || !$hasReadPositions || $lastReadPostId === null || $lastReadPostId <= 0 || $totalPosts <= 0) {
            return null;
        }

        $firstUnreadPosts = $posts?->findBy(
            ['thread_id' => $threadId, 'id' => ['>' => $lastReadPostId]],
            ['id' => 'ASC'],
            1
        ) ?? [];

        if (!empty($firstUnreadPosts)) {
            $firstUnreadPostId = (int)($firstUnreadPosts[0]->id ?? 0);
            if ($firstUnreadPostId > 0) {
                $unreadPage = PostPageResolver::resolvePageForPost($threadId, $firstUnreadPostId, $posts, $settings, $perPage);
                return $threadUrl . '?page=' . $unreadPage . '#post-' . $firstUnreadPostId;
            }
        }

        return null;
    }
}
