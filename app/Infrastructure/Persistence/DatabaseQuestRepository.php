<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Repositories\QuestRepositoryInterface;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseQuestRepository as CanonicalDatabaseQuestRepository;

class DatabaseQuestRepository extends CanonicalDatabaseQuestRepository implements QuestRepositoryInterface
{
}
