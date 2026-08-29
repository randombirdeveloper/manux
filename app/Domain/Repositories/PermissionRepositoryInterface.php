<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Permission;

interface PermissionRepositoryInterface extends RepositoryInterface
{
    public function findBySlug(string $slug): ?Permission;

    public function findByRole(int $roleId): array;
}
