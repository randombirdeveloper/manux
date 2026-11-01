<?php

declare(strict_types=1);

namespace App\Modules\Forum\Application\Service;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\Forum\Application\Port\ThreadDenormalizationPortInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use Throwable;

final class ThreadDenormalizationService implements ThreadDenormalizationPortInterface
{
    public function __construct(
        private readonly ?ThreadRepositoryInterface $threads = null,
        private readonly ?PostRepositoryInterface $posts = null,
        private readonly ?CategoryRepositoryInterface $categories = null,
        private readonly ?EntityStoreInterface $entityStore = null
    ) {
    }

    public function onPostPublished(
        Thread $thread,
        Post $post,
        ?Category $category = null,
        ?string $authorUsername = null
    ): void {
        $resolvedAuthor = $authorUsername ?? ($post->author_name ?: $thread->author_name);
        $now = $post->created_at !== '' ? $post->created_at : date('Y-m-d H:i:s');

        if ($thread->first_post_id === null && $post->id !== null && (int)$thread->reply_count === 0 && $post->position === 0) {
            $thread->first_post_id = $post->id;
        } else {
            $currentReplies = max(0, (int)($thread->reply_count ?? 0));
            $thread->reply_count = $currentReplies + 1;
            if ($post->position <= 0) {
                $post->position = $thread->reply_count;
            }
        }

        if ($post->id !== null) {
            $thread->last_post_id = $post->id;
        }
        $thread->last_post_at = $now;
        $thread->last_post_user_id = $post->user_id;
        if ($resolvedAuthor !== null && $resolvedAuthor !== '') {
            $thread->last_post_username = $resolvedAuthor;
        }
        $thread->updated_at = $now;

        if ($post->is_solution) {
            $thread->is_solved = true;
            $thread->solution_post_id = $post->id;
        }

        $this->posts?->save($post);
        $this->threads?->save($thread);

        if ($category instanceof Category) {
            $category->posts_count = max(0, (int)($category->posts_count ?? 0)) + 1;
            if ($thread->id !== null) {
                $category->last_thread_id = $thread->id;
            }
            $category->last_thread_title = $thread->title;
            $category->last_thread_slug = $thread->slug;
            $category->last_post_id = $post->id;
            $category->last_post_at = $now;
            $category->last_post_user_id = $post->user_id;
            if ($resolvedAuthor !== null && $resolvedAuthor !== '') {
                $category->last_post_username = $resolvedAuthor;
            }
            if ($this->categories !== null && method_exists($this->categories, 'save')) {
                $this->categories->save($category);
            }
        }
    }

    public function rebuildThreadAndPostPositions(Thread $thread, ?array $threadPosts = null): Thread
    {
        $postsList = $threadPosts;
        if ($postsList === null && $this->posts !== null && $thread->id !== null) {
            $postsList = $this->posts->findByThread($thread->id, 10000, 0);
        }
        $postsList = is_array($postsList) ? $postsList : [];

        $activePosts = array_values(array_filter(
            $postsList,
            static fn (mixed $p): bool => $p instanceof Post && $p->deleted_at === null
        ));

        usort($activePosts, static function (Post $a, Post $b): int {
            $cmp = strcmp($a->created_at, $b->created_at);
            if ($cmp !== 0) {
                return $cmp;
            }
            return ((int)$a->id) <=> ((int)$b->id);
        });

        $firstPost = null;
        $lastPost = null;
        $solutionPost = null;

        foreach ($activePosts as $index => $post) {
            $positionChanged = $post->position !== $index;
            $post->position = $index;
            if ($index === 0) {
                $firstPost = $post;
            }
            $lastPost = $post;
            if ($post->is_solution) {
                $solutionPost = $post;
            }
            if ($positionChanged || $post->id === null) {
                $this->posts?->save($post);
            }
        }

        $totalPosts = count($activePosts);
        $thread->reply_count = $totalPosts > 1 ? $totalPosts - 1 : 0;
        $thread->first_post_id = $firstPost?->id;
        $thread->last_post_id = $lastPost?->id;
        $thread->last_post_at = $lastPost !== null ? $lastPost->created_at : ($thread->updated_at ?: $thread->created_at);
        $thread->last_post_user_id = $lastPost !== null ? $lastPost->user_id : $thread->user_id;
        if ($lastPost !== null && $lastPost->author_name !== null && $lastPost->author_name !== '') {
            $thread->last_post_username = $lastPost->author_name;
        }
        $thread->is_solved = $solutionPost !== null;
        $thread->solution_post_id = $solutionPost?->id;

        $this->threads?->save($thread);

        return $thread;
    }

    public function findPostsByPositionRange(int $threadId, int $page = 1, int $perPage = 20, ?array $inMemoryPosts = null): array
    {
        $safePage = max(1, $page);
        $safePerPage = max(1, $perPage);
        $startPos = ($safePage - 1) * $safePerPage;
        $endPos = $startPos + $safePerPage - 1;

        if ($inMemoryPosts !== null) {
            return array_values(array_filter(
                $inMemoryPosts,
                static fn (mixed $p): bool => $p instanceof Post
                    && $p->thread_id === $threadId
                    && $p->deleted_at === null
                    && $p->position >= $startPos
                    && $p->position <= $endPos
            ));
        }

        if ($this->entityStore !== null) {
            try {
                $rows = $this->entityStore->query('posts', 'p')
                    ->select('p.*')
                    ->where('p.thread_id', $threadId)
                    ->whereNull('p.deleted_at')
                    ->where('p.position', '>=', $startPos)
                    ->where('p.position', '<=', $endPos)
                    ->orderBy('p.position', 'ASC')
                    ->get();

                return array_map(static function (array|object $row): Post {
                    $data = is_object($row) ? get_object_vars($row) : $row;
                    return new Post($data);
                }, $rows);
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }

        if ($this->posts !== null) {
            return $this->posts->findByThread($threadId, $safePerPage, $startPos);
        }

        return [];
    }
}
