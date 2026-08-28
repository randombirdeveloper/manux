<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Cqrs\QueryHandlerInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Thread;

class GetThreadListHandler implements QueryHandlerInterface
{
    private EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
    }

    public function handle(object $query): array
    {
        assert($query instanceof GetThreadListQuery);

        $criteria = [];
        if ($query->category_id !== null) {
            $criteria['category_id'] = $query->category_id;
        }

        return $this->em->findBy(Thread::class, $criteria, ['id' => 'DESC'], $query->limit);
    }
}

