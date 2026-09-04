<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Role;
use App\Domain\Repositories\RoleRepositoryInterface;

class EntityManagerRoleRepository implements RoleRepositoryInterface
{
    private ?EntityStoreInterface $em;

    public function __construct(
        ?EntityStoreInterface $em = null
    ) {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
    }

    public function find(int $id): ?Role
    {
        $result = $this->em?->find(Role::class, $id);
        return ($result instanceof Role) ? $result : null;
    }

    public function findAll(): array
    {
        return $this->em !== null ? $this->em->findAll(Role::class) : [];
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em !== null ? $this->em->findBy(Role::class, $criteria, $orderBy ?? [], $limit, $offset) : [];
    }

    public function findOneBy(array $criteria): ?Role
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

    public function findByCode(string $code): ?Role
    {
        return $this->findOneBy(['code' => $code]);
    }

    public function findSystemRoles(): array
    {
        return $this->findBy(['is_system' => 1]);
    }

    public function findDefaultRole(): ?Role
    {
        return $this->findOneBy(['is_default' => 1]);
    }
}
