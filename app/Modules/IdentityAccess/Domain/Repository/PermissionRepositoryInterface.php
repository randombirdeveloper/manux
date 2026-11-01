<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Domain\Repository;

use App\Domain\Entities\Permission;
use App\Domain\Repositories\RepositoryInterface;

interface PermissionRepositoryInterface extends RepositoryInterface
{
    public function find(int $id): ?Permission;

    public function findAll(): array;

    public function findBySlug(string $slug): ?Permission;

    public function findByName(string $name): ?Permission;

    public function findByRole(int $roleId): array;

    public function save(object $permission): void;

    public function delete(object $permission): void;
}
