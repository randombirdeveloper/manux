<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Repositories\PostReactionRepositoryInterface;
use App\Modules\Engagement\Infrastructure\Persistence\DatabasePostReactionRepository as CanonicalDatabasePostReactionRepository;

class DatabasePostReactionRepository extends CanonicalDatabasePostReactionRepository implements PostReactionRepositoryInterface
{
}
