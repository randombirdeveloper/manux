<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Cqrs\QueryHandlerInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Thread;
use App\Domain\Repositories\ThreadRepositoryInterface;

class GetThreadListHandler implements QueryHandlerInterface
{
    private ThreadRepositoryInterface|EntityStoreInterface $storage;

    public function __construct(ThreadRepositoryInterface|EntityStoreInterface $storage)
    {
        $this->storage = $storage;
    }

    public function handle(object $query): array
    {
        assert($query instanceof GetThreadListQuery);

        $criteria = [];
        if ($query->category_id !== null) {
            $criteria['category_id'] = $query->category_id;
        }

        return $this->storage->findBy(Thread::class, $criteria, ['id' => 'DESC'], $query->limit);
    }
}
