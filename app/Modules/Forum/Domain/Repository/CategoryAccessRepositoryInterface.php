<?php

declare(strict_types=1);

namespace App\Modules\Forum\Domain\Repository;

interface CategoryAccessRepositoryInterface
{
    public function findAll(): array;

    public function findRolesForCategory(int $categoryId): array;

    public function canAccess(int $categoryId, int $roleId): bool;

    public function grant(int $categoryId, int $roleId): void;

    public function revoke(int $categoryId, int $roleId): void;

    public function syncRoles(int $categoryId, array $roles): void;
}
