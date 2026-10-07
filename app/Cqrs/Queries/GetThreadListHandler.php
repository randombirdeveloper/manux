<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Cqrs\QueryHandlerInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;

class GetThreadListHandler implements QueryHandlerInterface
{
    private ThreadRepositoryInterface $storage;

    public function __construct(ThreadRepositoryInterface $storage)
    {
        $this->storage = $storage;
    }

    public function handle(object $query): array
    {
        if (!$query instanceof GetThreadListQuery) {
            throw new \InvalidArgumentException('Expected instance of ' . GetThreadListQuery::class);
        }

        $criteria = [];
        if ($query->category_id !== null) {
            $criteria['category_id'] = $query->category_id;
        }

        return $this->storage->findBy($criteria, ['id' => 'DESC'], $query->limit);
    }
}
