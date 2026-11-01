<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Cqrs\QueryHandlerInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Modules\Engagement\Domain\Repository\PostReactionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;

class GetThreadDetailHandler implements QueryHandlerInterface
{
    private ThreadRepositoryInterface $storage;
    private ?PostRepositoryInterface $postRepo;
    private ?PostReactionRepositoryInterface $reactionRepo;

    public function __construct(
        ThreadRepositoryInterface $storage,
        mixed $postRepoOrReactionRepo = null,
        ?PostReactionRepositoryInterface $reactionRepo = null
    ) {
        $this->storage = $storage;
        if ($postRepoOrReactionRepo instanceof PostReactionRepositoryInterface) {
            $this->postRepo = function_exists('app') && app()->has(PostRepositoryInterface::class) ? app(PostRepositoryInterface::class) : null;
            $this->reactionRepo = $postRepoOrReactionRepo;
        } else {
            $this->postRepo = $postRepoOrReactionRepo instanceof PostRepositoryInterface
                ? $postRepoOrReactionRepo
                : (function_exists('app') && app()->has(PostRepositoryInterface::class) ? app(PostRepositoryInterface::class) : null);
            $this->reactionRepo = $reactionRepo;
        }
    }

    public function handle(object $query): ?array
    {
        if (!$query instanceof GetThreadDetailQuery) {
            throw new \InvalidArgumentException('Expected instance of ' . GetThreadDetailQuery::class);
        }

        $thread = $this->storage->find($query->threadId);
        if (!$thread instanceof Thread) {
            return null;
        }

        $posts = $this->postRepo !== null
            ? $this->postRepo->findBy(['thread_id' => $query->threadId], ['id' => 'ASC'])
            : [];

        $postIds = [];
        foreach ($posts as $post) {
            if ($post instanceof Post && $post->id !== null) {
                $postIds[] = (int)$post->id;
            }
        }

        $reactions = [];
        if ($this->reactionRepo !== null && !empty($postIds)) {
            $reactions = $this->reactionRepo->summariesForPosts(1, $postIds, null);
        }

        return [
            'thread' => $thread,
            'posts' => $posts,
            'reactions' => $reactions,
        ];
    }
}
