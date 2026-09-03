<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Repositories\PollRepositoryInterface;
use App\Modules\Forum\Infrastructure\Persistence\EntityManagerPollRepository as CanonicalEntityManagerPollRepository;

class EntityManagerPollRepository extends CanonicalEntityManagerPollRepository implements PollRepositoryInterface
{
}
