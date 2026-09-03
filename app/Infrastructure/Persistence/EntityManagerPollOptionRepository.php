<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Repositories\PollOptionRepositoryInterface;
use App\Modules\Forum\Infrastructure\Persistence\EntityManagerPollOptionRepository as CanonicalEntityManagerPollOptionRepository;

class EntityManagerPollOptionRepository extends CanonicalEntityManagerPollOptionRepository implements PollOptionRepositoryInterface
{
}
