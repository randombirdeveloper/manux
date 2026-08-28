<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Cqrs\QueryHandlerInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;

class GetThreadDetailHandler implements QueryHandlerInterface
{
    private EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
    }

    public function handle(object $query): ?array
    {
        assert($query instanceof GetThreadDetailQuery);

        $thread = $this->em->find(Thread::class, $query->threadId);
        if (!$thread instanceof Thread) {
            return null;
        }

        $posts = $this->em->findBy(Post::class, ['thread_id' => $query->threadId], ['id' => 'ASC']);

        return [
            'thread' => $thread,
            'posts' => $posts,
        ];
    }
}
