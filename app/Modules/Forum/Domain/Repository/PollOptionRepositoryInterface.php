<?php

declare(strict_types=1);

namespace App\Modules\Forum\Domain\Repository;

use App\Domain\Entities\PollOption;

interface PollOptionRepositoryInterface
{
    public function find(int $id): ?PollOption;

    public function findByPollId(int $pollId): array;

    public function save(PollOption $option): void;

    public function delete(PollOption $option): void;
}
