<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\User;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;

class EntityManagerUserRepository implements UserRepositoryInterface
{
    public function __construct(
        private ?EntityStoreInterface $em = null
    ) {
        if ($this->em === null && function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->em = app(EntityStoreInterface::class);
        }
    }

    public function find(int $id): ?User
    {
        $result = $this->em?->find(User::class, $id);
        return ($result instanceof User) ? $result : null;
    }

    public function findAll(): array
    {
        return $this->em !== null ? $this->em->findAll(User::class) : [];
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em !== null ? $this->em->findBy(User::class, $criteria, $orderBy ?? [], $limit, $offset) : [];
    }

    public function findOneBy(array $criteria): ?User
    {
        $results = $this->findBy($criteria, null, 1);
        return $results[0] ?? null;
    }

    public function save(object $entity): void
    {
        $this->em?->save($entity);
    }

    public function delete(object $entity): void
    {
        $this->em?->delete($entity);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->findOneBy(['email' => $email]);
    }

    public function findByUsername(string $username): ?User
    {
        return $this->findOneBy(['username' => $username]);
    }

    public function count(array $criteria = []): int
    {
        return $this->em !== null ? $this->em->count(User::class, $criteria) : 0;
    }
}
