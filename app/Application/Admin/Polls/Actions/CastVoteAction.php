<?php

declare(strict_types=1);

namespace App\Application\Admin\Polls\Actions;

use App\Application\Admin\Polls\Support\PollEventDispatcher;
use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;
use App\Domain\Entities\Vote;
use App\Exceptions\HttpException;
use App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollRepositoryInterface;
use App\Shared\Application\Transaction\TransactionManagerInterface;

final class CastVoteAction
{
    public function __construct(
        private readonly PollRepositoryInterface $polls,
        private readonly PollOptionRepositoryInterface $options,
        private readonly ?VoteRepositoryInterface $votes,
        private readonly ?TransactionManagerInterface $transactionManager,
        private readonly PollEventDispatcher $eventDispatcher
    ) {
    }

    public function castVote(int $pollId, int $userId, array $optionIds, ?int $tenantId = null): array
    {
        if ($userId <= 0) {
            throw new HttpException(401, (string)__('polls.validation.guest_cannot_vote'));
        }

        $poll = $this->polls->find($pollId);
        if (!$poll instanceof Poll) {
            throw new HttpException(404, (string)__('errors.not_found'));
        }

        if ($tenantId !== null && $poll->tenant_id !== null && (int)$poll->tenant_id !== $tenantId) {
            throw new HttpException(404, (string)__('errors.not_found'));
        }

        if ($poll->is_closed || (!empty($poll->expires_at) && (strtotime($poll->expires_at) ?: 0) < time())) {
            throw new HttpException(410, (string)__('polls.validation.poll_expired'));
        }

        $cleanOptionIds = array_values(array_unique(array_map('intval', $optionIds)));
        if (empty($cleanOptionIds)) {
            throw new HttpException(422, (string)__('errors.bad_request'));
        }

        $maxChoices = $poll->is_multiple_choice ? max(1, $poll->max_choices) : 1;
        if (count($cleanOptionIds) > $maxChoices) {
            throw new HttpException(422, (string)__('polls.validation.too_many_choices'));
        }

        $allOptions = $this->options->findByPollId($pollId);
        $validOptionMap = [];
        foreach ($allOptions as $o) {
            if ($o instanceof PollOption) {
                $validOptionMap[(int)$o->id] = $o;
            }
        }

        foreach ($cleanOptionIds as $id) {
            if (!isset($validOptionMap[$id])) {
                throw new HttpException(404, (string)__('errors.not_found'));
            }
        }

        $existingVotes = [];
        if ($this->votes !== null) {
            foreach ($validOptionMap as $optId => $opt) {
                $existing = $this->votes->findByUserAndTarget($userId, 'poll_option', $optId);
                if ($existing instanceof Vote) {
                    $existingVotes[] = $existing;
                }
            }
        }

        if (!empty($existingVotes)) {
            if (!$poll->allow_revote) {
                throw new HttpException(409, (string)__('polls.validation.revote_not_allowed'));
            }
        }

        $callback = function () use ($cleanOptionIds, $userId, $validOptionMap, $existingVotes): int {
            if (!empty($existingVotes) && $this->votes !== null) {
                foreach ($existingVotes as $v) {
                    $this->votes->delete($v);
                }
            }

            if ($this->votes !== null) {
                foreach ($cleanOptionIds as $optId) {
                    $voteRecord = new Vote();
                    $voteRecord->user_id = $userId;
                    $voteRecord->votable_type = 'poll_option';
                    $voteRecord->votable_id = $optId;
                    $voteRecord->value = 1;
                    $this->votes->save($voteRecord);
                }
            }

            $totalVotes = 0;
            foreach ($validOptionMap as $optId => $opt) {
                $count = $this->reconcileOptionVotesCount($optId);
                $opt->votes_count = $count;
                $this->options->save($opt);
                $totalVotes += $count;
            }

            return $totalVotes;
        };

        $totalVotes = $this->transactionManager !== null
            ? $this->transactionManager->transactional($callback)
            : $callback();

        $this->eventDispatcher->dispatchVoted($pollId, (int)$poll->thread_id, $userId, $cleanOptionIds, $tenantId);

        return [
            'message' => (string)__('polls.vote_success'),
            'total_votes' => $totalVotes,
        ];
    }

    private function reconcileOptionVotesCount(int $optionId): int
    {
        if ($this->votes !== null) {
            return $this->votes->sumByTarget('poll_option', $optionId);
        }
        return 0;
    }
}
