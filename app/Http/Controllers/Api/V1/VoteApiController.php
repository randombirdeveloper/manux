<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Database\EntityManager;
use App\Domain\Entities\Vote;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class VoteApiController extends ApiController
{
    private EntityManager $em;
    private Translator $translator;

    public function __construct(?EntityManager $em = null, ?Translator $translator = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->translator = $translator ?? new Translator();
    }

    public function voteThread(Psr7Request $request, int $threadId): Psr7Response
    {
        return $this->processVote($request, 'thread', $threadId);
    }

    public function votePost(Psr7Request $request, int $postId): Psr7Response
    {
        return $this->processVote($request, 'post', $postId);
    }

    private function processVote(Psr7Request $request, string $type, int $targetId): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $userId = (int)($request->getAttribute('auth_user_id') ?? $request->getAttribute('user_id') ?? $body['user_id'] ?? 1);
        $value = (int)($body['value'] ?? 1);
        $value = $value >= 0 ? 1 : -1;

        $existing = $this->em->findOneBy(Vote::class, [
            'user_id' => $userId,
            'votable_type' => $type,
            'votable_id' => $targetId,
        ]);

        if ($existing) {
            $existing->value = $value;
            $this->em->save($existing);
        } else {
            $vote = new Vote();
            $vote->user_id = $userId;
            $vote->votable_type = $type;
            $vote->votable_id = $targetId;
            $vote->value = $value;
            $this->em->save($vote);
        }

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.vote_recorded'),
            'type' => $type,
            'target_id' => $targetId,
            'value' => $value,
        ]);
    }
}

