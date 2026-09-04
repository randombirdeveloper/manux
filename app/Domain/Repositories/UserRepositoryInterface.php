<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface as CanonicalUserRepositoryInterface;

interface UserRepositoryInterface extends CanonicalUserRepositoryInterface, RepositoryInterface
{
}
