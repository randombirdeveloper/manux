<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Database\EntityManager;
use App\Domain\Entities\ThreadSubscription;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class SubscriptionApiController extends ApiController
{
    private EntityManager $em;
    private Translator $translator;

    public function __construct(?EntityManager $em = null, ?Translator $translator = null)
    {
        $this->em = $em ?? new EntityManager();
        $this->translator = $translator ?? new Translator();
    }

    public function toggle(Psr7Request $request, int $threadId): Psr7Response
    {
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $userId = (int)($request->getAttribute('auth_user_id') ?? $request->getAttribute('user_id') ?? $body['user_id'] ?? 1);

        $existing = $this->em->findOneBy(ThreadSubscription::class, [
            'user_id' => $userId,
            'thread_id' => $threadId,
        ]);

        if ($existing) {
            $this->em->delete($existing);
            return $this->jsonResponse(['message' => $this->translator->trans('messages.unsubscribed'), 'subscribed' => false]);
        }

        $sub = new ThreadSubscription();
        $sub->user_id = $userId;
        $sub->thread_id = $threadId;
        $this->em->save($sub);

        return $this->jsonResponse(['message' => $this->translator->trans('messages.subscribed'), 'subscribed' => true], 201);
    }
}

