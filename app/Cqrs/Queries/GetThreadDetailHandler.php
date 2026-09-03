<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Cqrs\QueryHandlerInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Repositories\ThreadRepositoryInterface;

class GetThreadDetailHandler implements QueryHandlerInterface
{
    private ThreadRepositoryInterface|EntityStoreInterface $storage;

    public function __construct(ThreadRepositoryInterface|EntityStoreInterface $storage)
    {
        $this->storage = $storage;
    }

    public function handle(object $query): ?array
    {
        assert($query instanceof GetThreadDetailQuery);

        $thread = $this->storage->find(Thread::class, $query->threadId);
        if (!$thread instanceof Thread) {
            return null;
        }

        $posts = $this->storage->findBy(Post::class, ['thread_id' => $query->threadId], ['id' => 'ASC']);

        return [
            'thread' => $thread,
            'posts' => $posts,
        ];
    }
}
