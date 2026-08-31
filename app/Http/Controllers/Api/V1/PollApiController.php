<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;
use App\Domain\Entities\Vote;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class PollApiController extends ApiController
{
    private EntityStoreInterface $em;
    private Translator $translator;
    private ?RealtimeStreamProviderInterface $streamProvider;

    public function __construct(
        ?EntityStoreInterface $em = null,
        ?Translator $translator = null,
        ?RealtimeStreamProviderInterface $streamProvider = null
    ) {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->streamProvider = $streamProvider ?? (app()->has(RealtimeStreamProviderInterface::class) ? app(RealtimeStreamProviderInterface::class) : null);
    }

    public function show(Psr7Request $request, int|string $id): Psr7Response
    {
        $pollId = (int)$id;
        $poll = $this->em->find(Poll::class, $pollId);
        if (!$poll instanceof Poll) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $options = $this->em->findBy(PollOption::class, ['poll_id' => $poll->id]);

        return $this->jsonResponse([
            'poll' => [
                'id' => $poll->id,
                'question' => $poll->question,
                'is_multiple_choice' => $poll->is_multiple_choice,
                'is_closed' => $poll->is_closed,
            ],
            'options' => array_map(function (mixed $o): array {
                assert($o instanceof PollOption);
                return [
                    'id' => $o->id,
                    'option_text' => $o->option_text,
                    'votes_count' => $o->votes_count,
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
        $optionId = (int)($body['option_id'] ?? 0);
        $userId = $this->authenticatedUserId($request);

        $poll = $this->em->find(Poll::class, $pollId);
        if (!$poll instanceof Poll) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $option = $this->em->find(PollOption::class, $optionId);
        if (!$option instanceof PollOption || $option->poll_id !== $pollId) {
            return $this->jsonError($this->translator->trans('errors.not_found'), 404);
        }

        $optionsToCheck = $poll->is_multiple_choice ? [$option] : $this->em->findBy(PollOption::class, ['poll_id' => $pollId]);

        foreach ($optionsToCheck as $optItem) {
            if (!$optItem instanceof PollOption) {
                continue;
            }
            $existingVote = $this->em->findOneBy(Vote::class, [
                'user_id' => $userId,
                'votable_type' => 'poll_option',
                'votable_id' => $optItem->id,
            ]);
            if ($existingVote !== null) {
                return $this->jsonError($this->translator->trans('messages.already_voted'), 400);
            }
        }

        $voteRecord = new Vote();
        $voteRecord->user_id = $userId;
        $voteRecord->votable_type = 'poll_option';
        $voteRecord->votable_id = (int)$option->id;
        $voteRecord->value = 1;
        $this->em->save($voteRecord);

        $option->votes_count++;
        $this->em->save($option);

        if ($this->streamProvider !== null) {
            $channel = "thread_{$poll->thread_id}";
            $this->streamProvider->broadcastEvent($channel, 'poll_updated', [
                'poll_id' => $pollId,
                'option_id' => $optionId,
                'votes_count' => $option->votes_count,
            ]);
        }

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.vote_recorded'),
            'votes_count' => $option->votes_count,
        ]);
    }

    public function results(Psr7Request $request, int|string $id): Psr7Response
    {
        return $this->show($request, $id);
    }
}
