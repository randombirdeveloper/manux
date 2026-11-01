<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Vote;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\Vote;
use App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface;
use App\Exceptions\ValidationException;
use App\Events\Hook;

class CastVoteHandler implements CommandHandlerInterface
{
    private VoteRepositoryInterface $votes;

    public function __construct(?VoteRepositoryInterface $votes = null)
    {
        $this->votes = $votes ?? app(VoteRepositoryInterface::class);
    }

    public function handle(object $command): Vote
    {
        if (!$command instanceof CastVoteCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . CastVoteCommand::class);
        }

        if (!in_array($command->value, [1, -1], true)) {
            throw new ValidationException(['value' => [__('validation.in')]]);
        }

        $existing = $this->votes->findByUserAndTarget($command->userId, $command->votableType, $command->votableId);
        if ($existing !== null) {
            if ($existing->value === $command->value) {
                return $existing;
            }
            $existing->value = $command->value;
            $this->votes->save($existing);
            Hook::doAction('vote.cast', $existing);
            return $existing;
        }

        $vote = new Vote();
        $vote->user_id = $command->userId;
        $vote->votable_type = $command->votableType;
        $vote->votable_id = $command->votableId;
        $vote->value = $command->value;

        $this->votes->save($vote);
        Hook::doAction('vote.cast', $vote);

        return $vote;
    }
}
