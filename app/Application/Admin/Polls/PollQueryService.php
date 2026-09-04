<?php

declare(strict_types=1);

namespace App\Application\Admin\Polls;

use App\Domain\Entities\Poll;
use App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollRepositoryInterface;

final class PollQueryService
{
    public function __construct(
        private readonly PollRepositoryInterface $polls,
        private readonly PollOptionRepositoryInterface $options
    ) {
    }

    public function getAllPolls(): array
    {
        return $this->polls->findAll();
    }

    public function getPoll(int $id): ?Poll
    {
        return $this->polls->find($id);
    }

    public function getPollOptions(int $pollId): array
    {
        return $this->options->findByPollId($pollId);
    }
}
