<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Cqrs\QueryHandlerInterface;
use App\Database\EntityManager;
use App\Domain\Entities\Thread;

class GetThreadListHandler implements QueryHandlerInterface
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? new EntityManager();
    }

    public function handle(object $query): array
    {
        /** @var GetThreadListQuery $q */
        $q = $query;

        $criteria = [];
        if ($q->category_id !== null) {
            $criteria['category_id'] = $q->category_id;
        }

        return $this->em->findBy(Thread::class, $criteria, ['id' => 'DESC'], $q->limit);
    }
}
