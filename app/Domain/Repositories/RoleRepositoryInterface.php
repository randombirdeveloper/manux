<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface as CanonicalRoleRepositoryInterface;

interface RoleRepositoryInterface extends CanonicalRoleRepositoryInterface, RepositoryInterface
{
}
