<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface CategoryAccessRepositoryInterface
{
    public function findRolesForCategory(int $categoryId): array;

    public function canAccess(int $categoryId, int $roleId): bool;

    public function grant(int $categoryId, int $roleId): void;

    public function revoke(int $categoryId, int $roleId): void;
}
