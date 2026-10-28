<?php

declare(strict_types=1);

namespace App\Modules\Moderation\Application\Service;

use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\ThreadRedirect;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRedirectRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Security\AuditLoggerInterface;
use InvalidArgumentException;

final class InlineModerationService
{
    private array $redirects = [];

    public function __construct(
        private readonly ThreadRepositoryInterface $threads,
        private readonly PostRepositoryInterface $posts,
        private readonly ?AuditLoggerInterface $audit = null,
        private readonly ?ThreadRedirectRepositoryInterface $redirectRepository = null
    ) {
    }

    public function mergeThreads(
        int $actorId,
        array $sourceThreadIds,
        int $targetThreadId,
        bool $createRedirect = true
    ): array {
        $target = $this->threads->find($targetThreadId);
        if (!$target instanceof Thread || $target->deleted_at !== null) {
            throw new InvalidArgumentException('Target thread for merge was not found.');
        }

        $mergedSourceIds = [];
        $movedPostCount = 0;
        $now = date('Y-m-d H:i:s');

        foreach ($sourceThreadIds as $rawId) {
            $sourceId = (int)$rawId;
            if ($sourceId <= 0 || $sourceId === $targetThreadId) {
                continue;
            }
            $source = $this->threads->find($sourceId);
            if (!$source instanceof Thread || $source->deleted_at !== null) {
                continue;
            }

            $sourcePosts = $this->posts->findByThread($sourceId, 500, 0);
            $firstPostHasOp = isset($sourcePosts[0]) && $sourcePosts[0] instanceof Post
                && trim((string)$sourcePosts[0]->content) === trim($source->content);
            if (!$firstPostHasOp && trim($source->content) !== '') {
                $opPost = new Post([
                    'thread_id' => $targetThreadId,
                    'user_id' => $source->user_id,
                    'content' => $source->content,
                    'created_at' => $source->created_at ?: $now,
                    'updated_at' => $now,
                ]);
                $this->posts->save($opPost);
                $movedPostCount++;
            }

            foreach ($sourcePosts as $post) {
                if (!$post instanceof Post) {
                    continue;
                }
                $post->thread_id = $targetThreadId;
                $post->updated_at = $now;
                $this->posts->save($post);
                $movedPostCount++;
            }

            $source->is_locked = true;
            $source->lock_reason = 'Merged into thread #' . $targetThreadId;
            $source->deleted_at = $now;
            $source->updated_at = $now;
            $this->threads->save($source);

            if ($createRedirect) {
                $redirect = new ThreadRedirect([
                    'source_thread_id' => $sourceId,
                    'target_thread_id' => $targetThreadId,
                    'reason' => 'merge',
                    'created_by' => $actorId,
                    'created_at' => $now,
                ]);
                $this->redirects[$sourceId] = $redirect;
                $this->redirectRepository?->save($redirect);
            }

            $mergedSourceIds[] = $sourceId;
        }

        if (!empty($mergedSourceIds)) {
            $target->reply_count = max(0, (int)$target->reply_count + $movedPostCount);
            $target->updated_at = $now;
            $this->threads->save($target);

            $this->audit?->log('moderation.threads_merged', $actorId, [
                'target_thread_id' => $targetThreadId,
                'source_thread_ids' => $mergedSourceIds,
                'moved_post_count' => $movedPostCount,
                'redirect_created' => $createRedirect,
            ]);
        }

        return [
            'target_thread_id' => $targetThreadId,
            'merged_source_ids' => $mergedSourceIds,
            'moved_post_count' => $movedPostCount,
        ];
    }

    public function getRedirects(): array
    {
        return $this->redirects;
    }

    public function moveOrSplitPosts(
        int $actorId,
        array $postIds,
        int $targetThreadId = 0,
        ?string $newThreadTitle = null,
        ?int $targetCategoryId = null
    ): ?Thread {
        $selectedPosts = [];
        foreach ($postIds as $rawId) {
            $pid = (int)$rawId;
            if ($pid <= 0) {
                continue;
            }
            $post = $this->posts->find($pid);
            if ($post instanceof Post && $post->deleted_at === null) {
                $selectedPosts[] = $post;
            }
        }

        if (empty($selectedPosts)) {
            return null;
        }

        $now = date('Y-m-d H:i:s');
        $affectedSourceThreadIds = [];
        foreach ($selectedPosts as $p) {
            $affectedSourceThreadIds[$p->thread_id] = ($affectedSourceThreadIds[$p->thread_id] ?? 0) + 1;
        }

        if ($targetThreadId > 0) {
            $targetThread = $this->threads->find($targetThreadId);
            if (!$targetThread instanceof Thread) {
                throw new InvalidArgumentException('Target thread for post move was not found.');
            }
            $moved = 0;
            foreach ($selectedPosts as $post) {
                if ($post->thread_id === $targetThreadId) {
                    continue;
                }
                $post->thread_id = $targetThreadId;
                $post->updated_at = $now;
                $this->posts->save($post);
                $moved++;
            }
            $targetThread->reply_count = max(0, (int)$targetThread->reply_count + $moved);
            $targetThread->updated_at = $now;
            $this->threads->save($targetThread);

            $this->decrementSourceThreadReplyCounts($affectedSourceThreadIds, $targetThreadId, $now);

            $this->audit?->log('moderation.posts_moved', $actorId, [
                'target_thread_id' => $targetThreadId,
                'post_ids' => array_map(static fn (Post $p): ?int => $p->id, $selectedPosts),
            ]);
            return $targetThread;
        }

        $cleanTitle = trim((string)$newThreadTitle);
        if ($cleanTitle === '') {
            throw new InvalidArgumentException('A thread title is required when splitting posts into a new thread.');
        }

        $firstPost = array_shift($selectedPosts);
        $firstSourceThread = $this->threads->find($firstPost->thread_id);
        $categoryId = $targetCategoryId !== null && $targetCategoryId > 0
            ? $targetCategoryId
            : ($firstSourceThread instanceof Thread ? $firstSourceThread->category_id : 1);

        $slugBase = strtolower(trim((string)preg_replace('/[^a-z0-9]+/i', '-', $cleanTitle), '-')) ?: 'split-thread';
        $newThread = new Thread([
            'category_id' => $categoryId,
            'user_id' => $firstPost->user_id,
            'title' => $cleanTitle,
            'slug' => $slugBase . '-' . time(),
            'content' => $firstPost->content,
            'reply_count' => count($selectedPosts),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->threads->save($newThread);

        $firstPost->deleted_at = $now;
        $this->posts->save($firstPost);

        $newThreadId = (int)($newThread->id ?? 0);
        foreach ($selectedPosts as $remainingPost) {
            if ($newThreadId > 0) {
                $remainingPost->thread_id = $newThreadId;
            }
            $remainingPost->updated_at = $now;
            $this->posts->save($remainingPost);
        }

        $this->decrementSourceThreadReplyCounts($affectedSourceThreadIds, $newThreadId, $now);

        $this->audit?->log('moderation.posts_split', $actorId, [
            'new_thread_id' => $newThread->id,
            'category_id' => $categoryId,
            'title' => $cleanTitle,
        ]);

        return $newThread;
    }

    public function bulkApplyThreadAction(int $actorId, array $threadIds, string $action, array $params = []): int
    {
        $updated = 0;
        $now = date('Y-m-d H:i:s');

        foreach ($threadIds as $rawId) {
            $tid = (int)$rawId;
            $thread = $tid > 0 ? $this->threads->find($tid) : null;
            if (!$thread instanceof Thread) {
                continue;
            }

            switch ($action) {
                case 'lock': $thread->is_locked = true;
                    break;
                case 'unlock': $thread->is_locked = false;
                    break;
                case 'pin': $thread->is_pinned = true;
                    break;
                case 'unpin': $thread->is_pinned = false;
                    break;
                case 'solve': $thread->is_solved = true;
                    break;
                case 'unsolve': $thread->is_solved = false;
                    break;
                case 'prefix': $thread->prefix_id = isset($params['prefix_id']) ? (int)$params['prefix_id'] : null;
                    break;
                case 'move':
                    if (!empty($params['category_id'])) {
                        $thread->category_id = (int)$params['category_id'];
                    }
                    break;
                case 'soft_delete': $thread->deleted_at = $now;
                    break;
                case 'restore': $thread->deleted_at = null;
                    break;
                default: continue 2;
            }

            $thread->updated_at = $now;
            $this->threads->save($thread);
            $updated++;
        }

        if ($updated > 0) {
            $this->audit?->log('moderation.inline_bulk_threads', $actorId, [
                'action' => $action,
                'thread_ids' => $threadIds,
                'updated_count' => $updated,
            ]);
        }

        return $updated;
    }

    private function decrementSourceThreadReplyCounts(array $countsByThreadId, int $excludeThreadId, string $now): void
    {
        foreach ($countsByThreadId as $sourceThreadId => $decrement) {
            if ((int)$sourceThreadId === $excludeThreadId) {
                continue;
            }
            $sourceThread = $this->threads->find((int)$sourceThreadId);
            if ($sourceThread instanceof Thread) {
                $sourceThread->reply_count = max(0, (int)$sourceThread->reply_count - (int)$decrement);
                $sourceThread->updated_at = $now;
                $this->threads->save($sourceThread);
            }
        }
    }
}
