<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Modules\IdentityAccess\Domain\Repository\PermissionRepositoryInterface as CanonicalPermissionRepositoryInterface;

interface PermissionRepositoryInterface extends CanonicalPermissionRepositoryInterface, RepositoryInterface
{
}
