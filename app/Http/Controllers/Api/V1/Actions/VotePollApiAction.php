<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Actions;

use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;
use App\Domain\Entities\Vote;
use App\Exceptions\HttpException;
use App\I18n\Translator;
use App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollRepositoryInterface;

final class VotePollApiAction
{
    public function __construct(
        private readonly PollRepositoryInterface $polls,
        private readonly PollOptionRepositoryInterface $options,
        private readonly VoteRepositoryInterface $votes,
        private readonly Translator $translator,
        private readonly ?RealtimeStreamProviderInterface $streamProvider = null
    ) {
    }

    public function execute(int $pollId, int $userId, array $optionIds): array
    {
        $optionIds = array_values(array_unique(array_filter(
            array_map('intval', $optionIds),
            static fn (int $id): bool => $id > 0
        )));

        $poll = $this->polls->find($pollId);
        if (!$poll instanceof Poll) {
            throw new HttpException(404, $this->translator->trans('errors.not_found'));
        }

        if ($poll->is_closed || (!empty($poll->expires_at) && (strtotime($poll->expires_at) ?: 0) < time())) {
            throw new HttpException(422, $this->translator->trans('polls.validation.poll_expired'));
        }

        if (empty($optionIds)) {
            throw new HttpException(422, $this->translator->trans('errors.bad_request'));
        }

        $maxChoices = $poll->is_multiple_choice ? max(1, (int)($poll->max_choices ?? 1)) : 1;
        if (count($optionIds) > $maxChoices) {
            throw new HttpException(422, $this->translator->trans('polls.validation.too_many_choices'));
        }

        $allPollOptions = $this->options->findByPollId($pollId);
        $validOptionMap = [];
        foreach ($allPollOptions as $optItem) {
            if ($optItem instanceof PollOption) {
                $validOptionMap[(int)$optItem->id] = $optItem;
            }
        }

        foreach ($optionIds as $optId) {
            if (!isset($validOptionMap[$optId])) {
                throw new HttpException(404, $this->translator->trans('errors.not_found'));
            }
        }

        $existingVotes = [];
        foreach ($validOptionMap as $optId => $optItem) {
            $existingVote = $this->votes->findByUserAndTarget($userId, 'poll_option', $optId);
            if ($existingVote instanceof Vote) {
                $existingVotes[] = ['vote' => $existingVote, 'option' => $optItem];
            }
        }

        if (!empty($existingVotes)) {
            if (!$poll->allow_revote) {
                throw new HttpException(400, $this->translator->trans('polls.validation.revote_not_allowed'));
            }
            foreach ($existingVotes as $item) {
                $this->votes->delete($item['vote']);
                if ($item['option']->votes_count > 0) {
                    $item['option']->votes_count--;
                    $this->options->save($item['option']);
                }
            }
        }

        $totalVotes = 0;
        foreach ($optionIds as $optId) {
            $option = $validOptionMap[$optId];
            $voteRecord = new Vote();
            $voteRecord->user_id = $userId;
            $voteRecord->votable_type = 'poll_option';
            $voteRecord->votable_id = (int)$option->id;
            $voteRecord->value = 1;
            $this->votes->save($voteRecord);

            $option->votes_count++;
            $this->options->save($option);
        }

        foreach ($validOptionMap as $optItem) {
            $totalVotes += (int)$optItem->votes_count;
        }

        if ($this->streamProvider !== null && (int)$poll->thread_id > 0) {
            $channel = "thread_{$poll->thread_id}";
            $this->streamProvider->broadcastEvent($channel, 'poll_updated', [
                'poll_id' => $pollId,
                'option_ids' => $optionIds,
            ]);
        }

        return [
            'message' => $this->translator->trans('messages.vote_recorded'),
            'total_votes' => $totalVotes,
        ];
    }
}
