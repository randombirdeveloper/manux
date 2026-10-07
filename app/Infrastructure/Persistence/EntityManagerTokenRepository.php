<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\PersonalAccessTokenEntity;
use App\Domain\Repositories\TokenRepositoryInterface;

class EntityManagerTokenRepository implements TokenRepositoryInterface
{
    public function __construct(
        private EntityStoreInterface $em
    ) {
    }

    public function find(int $id): ?PersonalAccessTokenEntity
    {
        $result = $this->em->find(PersonalAccessTokenEntity::class, $id);
        return ($result instanceof PersonalAccessTokenEntity) ? $result : null;
    }

    public function findAll(): array
    {
        return $this->em->findAll(PersonalAccessTokenEntity::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(PersonalAccessTokenEntity::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?PersonalAccessTokenEntity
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

    public function findByTokenHash(string $tokenHash): ?PersonalAccessTokenEntity
    {
        return $this->findOneBy(['token_hash' => $tokenHash]);
    }

    public function findActiveByUser(int $userId): array
    {
        $tokens = $this->findBy(['user_id' => $userId], ['created_at' => 'DESC']);
        return array_filter($tokens, static fn (PersonalAccessTokenEntity $t): bool => $t->revoked_at === null);
    }

    public function revokeAllForUser(int $userId): int
    {
        $tokens = $this->findActiveByUser($userId);
        $count = 0;
        $now = date('Y-m-d H:i:s');
        foreach ($tokens as $token) {
            $token->revoked_at = $now;
            $this->save($token);
            $count++;
        }
        return $count;
    }
}
