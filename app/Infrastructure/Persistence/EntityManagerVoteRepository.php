<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Vote;
use App\Domain\Repositories\VoteRepositoryInterface;

class EntityManagerVoteRepository implements VoteRepositoryInterface
{
    public function __construct(
        private EntityStoreInterface $em
    ) {}

    public function find(int $id): ?Vote
    {
        $result = $this->em->find(Vote::class, $id);
        return ($result instanceof Vote) ? $result : null;
    }

    public function findAll(): array
    {
        return $this->em->findAll(Vote::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(Vote::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?Vote
    {
        $results = $this->findBy($criteria, null, 1);
        return $results[0] ?? null;
    }

    public function save(object $entity): void
    {
        $this->em->save($entity);
    }

    public function delete(object $entity): void
    {
        $this->em->delete($entity);
    }

    public function findByUserAndTarget(int $userId, string $votableType, int $votableId): ?Vote
    {
        return $this->findOneBy([
            'user_id' => $userId,
            'votable_type' => $votableType,
            'votable_id' => $votableId,
        ]);
    }

    public function sumByTarget(string $votableType, int $votableId): int
    {
        if (method_exists($this->em, 'getConnection')) {
            $pdo = $this->em->getConnection()->getPdo();
            $stmt = $pdo->prepare('SELECT COALESCE(SUM(value), 0) FROM votes WHERE votable_type = :type AND votable_id = :id');
            $stmt->execute([':type' => $votableType, ':id' => $votableId]);
            return (int)$stmt->fetchColumn();
        }

        $votes = $this->findBy(['votable_type' => $votableType, 'votable_id' => $votableId]);
        $sum = 0;
        foreach ($votes as $vote) {
            $sum += $vote->value;
        }
        return $sum;
    }
}
