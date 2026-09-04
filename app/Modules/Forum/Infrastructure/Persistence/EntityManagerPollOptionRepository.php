<?php

declare(strict_types=1);

namespace App\Modules\Forum\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\PollOption;
use App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface;

class EntityManagerPollOptionRepository implements PollOptionRepositoryInterface
{
    public function __construct(private ?EntityStoreInterface $em = null)
    {
        if ($this->em === null && function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->em = app(EntityStoreInterface::class);
        }
    }

    public function find(int $id): ?PollOption
    {
        $option = $this->em?->find(PollOption::class, $id);
        return $option instanceof PollOption ? $option : null;
    }

    public function findByPollId(int $pollId): array
    {
        return $this->em !== null ? $this->em->findBy(PollOption::class, ['poll_id' => $pollId]) : [];
    }

    public function save(PollOption $option): void
    {
        $this->em?->save($option);
    }

    public function delete(PollOption $option): void
    {
        $this->em?->delete($option);
    }
}
