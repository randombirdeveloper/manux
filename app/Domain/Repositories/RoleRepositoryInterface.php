<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Role;

interface RoleRepositoryInterface extends RepositoryInterface
{
    public function findByCode(string $code): ?Role;

    public function findSystemRoles(): array;

    public function findDefaultRole(): ?Role;
}
