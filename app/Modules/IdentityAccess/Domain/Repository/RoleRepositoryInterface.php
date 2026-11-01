<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Domain\Repository;

use App\Domain\Entities\Role;
use App\Domain\Repositories\RepositoryInterface;

interface RoleRepositoryInterface extends RepositoryInterface
{
    public function find(int $id): ?Role;

    public function findAll(): array;

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array;

    public function findByCode(string $code): ?Role;

    public function findSystemRoles(): array;

    public function findDefaultRole(): ?Role;

    public function findOneBy(array $criteria): ?Role;

    public function save(object $role): void;

    public function delete(object $role): void;
}
