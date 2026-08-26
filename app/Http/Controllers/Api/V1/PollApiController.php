<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Database\EntityManager;
use App\Domain\Entities\Poll;
use App\Domain\Entities\PollOption;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class PollApiController extends ApiController
{
    private EntityManager $em;
    private Translator $translator;

    public function __construct(?EntityManager $em = null, ?Translator $translator = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->translator = $translator ?? new Translator();
    }

    public function show(Psr7Request $request, int $id): Psr7Response
    {

        $poll = $this->em->find(Poll::class, $id);
        if (!$poll) {
            return $this->jsonError($this->translator->trans('error.not_found'), 404);
        }

        $options = $this->em->findBy(PollOption::class, ['poll_id' => $poll->id]);

        return $this->jsonResponse([
            'poll' => [
                'id' => $poll->id,
                'question' => $poll->question,
                'is_multiple_choice' => $poll->is_multiple_choice,
                'is_closed' => $poll->is_closed,
            ],
            'options' => array_map(fn($o) => [
                'id' => $o->id,
                'option_text' => $o->option_text,
                'votes_count' => $o->votes_count,
            ], $options),
        ]);
    }

    public function vote(Psr7Request $request, int $id): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $optionId = (int)($body['option_id'] ?? 0);
        $userId = (int)($request->getAttribute('auth_user_id') ?? $request->getAttribute('user_id') ?? $body['user_id'] ?? 1);

        $option = $this->em->find(PollOption::class, $optionId);
        if (!$option || $option->poll_id !== $id) {
            return $this->jsonError($this->translator->trans('error.not_found'), 404);
        }

        $existingVote = $this->em->findOneBy(\App\Domain\Entities\Vote::class, [
            'user_id' => $userId,
            'votable_type' => 'poll_option',
            'votable_id' => $option->id,
        ]);

        if ($existingVote) {
            return $this->jsonError($this->translator->trans('messages.already_voted'), 400);
        }

        $voteRecord = new \App\Domain\Entities\Vote();
        $voteRecord->user_id = $userId;
        $voteRecord->votable_type = 'poll_option';
        $voteRecord->votable_id = $option->id;
        $voteRecord->value = 1;
        $this->em->save($voteRecord);

        $option->votes_count++;
        $this->em->save($option);

        return $this->jsonResponse(['message' => $this->translator->trans('messages.vote_recorded'), 'votes_count' => $option->votes_count]);
    }
}

