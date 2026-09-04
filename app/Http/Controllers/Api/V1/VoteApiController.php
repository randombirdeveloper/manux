<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Entities\Vote;
use App\Modules\Engagement\Domain\Repository\VoteRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class VoteApiController extends ApiController
{
    private VoteRepositoryInterface $votes;
    private Translator $translator;

    public function __construct(
        ?VoteRepositoryInterface $votes = null,
        ?Translator $translator = null
    ) {
        $this->votes = $votes ?? app(VoteRepositoryInterface::class);
        $this->translator = $translator ?? app(Translator::class);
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
        $userId = $this->authenticatedUserId($request);
        $value = (int)($body['value'] ?? 1);
        $value = $value >= 0 ? 1 : -1;

        $existing = $this->votes->findByUserAndTarget($userId, $type, $targetId);

        if ($existing instanceof Vote) {
            $existing->value = $value;
            $this->votes->save($existing);
        } else {
            $vote = new Vote();
            $vote->user_id = $userId;
            $vote->votable_type = $type;
            $vote->votable_id = $targetId;
            $vote->value = $value;
            $this->votes->save($vote);
        }

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.vote_recorded'),
            'type' => $type,
            'target_id' => $targetId,
            'value' => $value,
        ]);
    }
}
