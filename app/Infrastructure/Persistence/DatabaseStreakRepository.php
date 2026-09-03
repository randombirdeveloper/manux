<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Repositories\StreakRepositoryInterface;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseStreakRepository as CanonicalDatabaseStreakRepository;

class DatabaseStreakRepository extends CanonicalDatabaseStreakRepository implements StreakRepositoryInterface
{
}
