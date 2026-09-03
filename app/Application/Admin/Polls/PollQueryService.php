<?php

declare(strict_types=1);

namespace App\Application\Admin\Polls;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;

final class PollQueryService
{
    public function __construct(
        private readonly EntityStoreInterface $entities
    ) {}

    public function getAllPolls(): array
    {
        return $this->entities->findBy(Poll::class, [], ['id' => 'DESC']);
    }

    public function getPoll(int $id): ?Poll
    {
        $poll = $this->entities->find(Poll::class, $id);
        return $poll instanceof Poll ? $poll : null;
    }

    public function getPollOptions(int $pollId): array
    {
        return $this->entities->findBy(PollOption::class, ['poll_id' => $pollId]);
    }
}
