<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;
use App\Domain\Entities\Vote;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollOptionRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PollRepositoryInterface;

class PollApiController extends ApiController
{
    private PollRepositoryInterface $polls;
    private PollOptionRepositoryInterface $options;
    private VoteRepositoryInterface $votes;
    private Translator $translator;
    private ?RealtimeStreamProviderInterface $streamProvider;

    public function __construct(
        ?PollRepositoryInterface $polls = null,
        ?PollOptionRepositoryInterface $options = null,
        ?VoteRepositoryInterface $votes = null,
        ?Translator $translator = null,
        ?RealtimeStreamProviderInterface $streamProvider = null
    ) {
        $this->polls = $polls ?? (function_exists('app') && app()->has(PollRepositoryInterface::class) ? app(PollRepositoryInterface::class) : new class implements PollRepositoryInterface {
            public function find(int $id): ?Poll { return null; }
            public function findAll(): array { return []; }
            public function findByThreadId(int $threadId): ?Poll { return null; }
            public function save(Poll $poll): void {}
            public function delete(Poll $poll): void {}
        });

        $this->options = $options ?? (function_exists('app') && app()->has(PollOptionRepositoryInterface::class) ? app(PollOptionRepositoryInterface::class) : new class implements PollOptionRepositoryInterface {
            public function find(int $id): ?PollOption { return null; }
            public function findByPollId(int $pollId): array { return []; }
            public function save(PollOption $option): void {}
            public function delete(PollOption $option): void {}
        });

        $this->votes = $votes ?? (function_exists('app') && app()->has(VoteRepositoryInterface::class) ? app(VoteRepositoryInterface::class) : new class implements VoteRepositoryInterface {
            public function find(int $id): ?Vote { return null; }
            public function findByUserAndTarget(int $userId, string $votableType, int $votableId): ?Vote { return null; }
            public function sumByTarget(string $votableType, int $votableId): int { return 0; }
            public function save(object $vote): void {}
            public function delete(object $vote): void {}
        });

        $this->translator = $translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : new Translator());
        $this->streamProvider = $streamProvider ?? (function_exists('app') && app()->has(RealtimeStreamProviderInterface::class) ? app(RealtimeStreamProviderInterface::class) : null);
    }

    public function show(Psr7Request $request, int|string $id): Psr7Response
    {
        $pollId = (int)$id;
        $poll = $this->polls->find($pollId);
        if (!$poll instanceof Poll) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $userId = $this->currentUserId($request);
        $options = $this->options->findByPollId((int)$poll->id);

        $userVoted = false;
        if ($userId > 0) {
            foreach ($options as $opt) {
                if ($opt instanceof PollOption) {
                    $v = $this->votes->findByUserAndTarget($userId, 'poll_option', (int)$opt->id);
                    if ($v !== null) {
                        $userVoted = true;
                        break;
                    }
                }
            }
        }

        $isExpired = !empty($poll->expires_at) && (strtotime($poll->expires_at) ?: 0) < time();
        $visibility = $poll->results_visibility;
        $hideResults = false;
        $notice = null;

        if ($visibility === 'after_vote' && !$userVoted) {
            $hideResults = true;
            $notice = $this->translator->trans('polls.results.hidden_until_voted');
        } elseif ($visibility === 'after_end' && !$isExpired) {
            $hideResults = true;
            $notice = $this->translator->trans('polls.results.hidden_until_ended');
        }

        return $this->jsonResponse([
            'poll' => [
                'id' => $poll->id,
                'question' => $poll->question,
                'is_multiple_choice' => $poll->is_multiple_choice,
                'max_choices' => $poll->max_choices,
                'is_anonymous' => $poll->is_anonymous,
                'is_closed' => $poll->is_closed,
                'expires_at' => $poll->expires_at,
                'results_visibility' => $visibility,
                'notice' => $notice,
            ],
            'options' => array_map(function (mixed $o) use ($hideResults): array {
                assert($o instanceof PollOption);
                return [
                    'id' => $o->id,
                    'option_text' => $o->option_text,
                    'votes_count' => $hideResults ? null : $o->votes_count,
                ];
            }, $options),
        ]);
    }

    public function vote(Psr7Request $request, int|string $id): Psr7Response
    {
        $pollId = (int)$id;
        $body = json_decode((string)$request->getBody(), true);
        if (!is_array($body)) {
            $parsed = $request->getParsedBody();
            $body = is_array($parsed) ? $parsed : [];
        }

        $userId = $this->authenticatedUserId($request);

        $poll = $this->polls->find($pollId);
        if (!$poll instanceof Poll) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        if ($poll->is_closed || (!empty($poll->expires_at) && (strtotime($poll->expires_at) ?: 0) < time())) {
            return $this->jsonError($this->translator->trans('polls.validation.poll_expired'), 422);
        }

        $optionIds = isset($body['option_ids']) && is_array($body['option_ids'])
            ? array_values(array_unique(array_map('intval', $body['option_ids'])))
            : (isset($body['option_id']) ? [(int)$body['option_id']] : []);

        if (empty($optionIds)) {
            return $this->jsonError($this->translator->trans('errors.bad_request'), 422);
        }

        $maxChoices = $poll->is_multiple_choice ? max(1, $poll->max_choices) : 1;
        if (count($optionIds) > $maxChoices) {
            return $this->jsonError($this->translator->trans('polls.validation.too_many_choices'), 422);
        }

        $allPollOptions = $this->options->findByPollId($pollId);
        $existingVotes = [];
        foreach ($allPollOptions as $optItem) {
            if (!$optItem instanceof PollOption) {
                continue;
            }
            $existingVote = $this->votes->findByUserAndTarget($userId, 'poll_option', (int)$optItem->id);
            if ($existingVote instanceof Vote) {
                $existingVotes[] = ['vote' => $existingVote, 'option' => $optItem];
            }
        }

        if (!empty($existingVotes)) {
            if (!$poll->allow_revote) {
                return $this->jsonError($this->translator->trans('polls.validation.revote_not_allowed'), 400);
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
            $option = $this->options->find($optId);
            if (!$option instanceof PollOption || $option->poll_id !== $pollId) {
                return $this->jsonError($this->translator->trans('errors.not_found'), 404);
            }

            $voteRecord = new Vote();
            $voteRecord->user_id = $poll->is_anonymous ? 0 : $userId;
            $voteRecord->votable_type = 'poll_option';
            $voteRecord->votable_id = (int)$option->id;
            $voteRecord->value = 1;
            $this->votes->save($voteRecord);

            $option->votes_count++;
            $this->options->save($option);
            $totalVotes += $option->votes_count;
        }

        if ($this->streamProvider !== null) {
            $channel = "thread_{$poll->thread_id}";
            $this->streamProvider->broadcastEvent($channel, 'poll_updated', [
                'poll_id' => $pollId,
                'option_ids' => $optionIds,
            ]);
        }

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.vote_recorded'),
            'total_votes' => $totalVotes,
        ]);
    }

    public function results(Psr7Request $request, int|string $id): Psr7Response
    {
        return $this->show($request, $id);
    }
}
