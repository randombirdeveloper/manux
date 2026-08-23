<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Cqrs\QueryHandlerInterface;
use App\Database\EntityManager;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;

class GetThreadDetailHandler implements QueryHandlerInterface
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? new EntityManager();
    }

    public function handle(object $query): ?array
    {
        /** @var GetThreadDetailQuery $q */
        $q = $query;

        /** @var Thread|null $thread */
        $thread = $this->em->find(Thread::class, $q->thread_id);
        if (!$thread) {
            return null;
        }

        $posts = $this->em->findBy(Post::class, ['thread_id' => $q->thread_id], ['id' => 'ASC']);

        return [
            'thread' => $thread,
            'posts' => $posts,
        ];
    }
}
