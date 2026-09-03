<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Repositories\UserSessionRepositoryInterface;
use App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseUserSessionRepository as CanonicalDatabaseUserSessionRepository;

class DatabaseUserSessionRepository extends CanonicalDatabaseUserSessionRepository implements UserSessionRepositoryInterface
{
}
