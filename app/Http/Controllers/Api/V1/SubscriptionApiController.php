<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Entities\ThreadSubscription;
use App\Domain\Repositories\SubscriptionRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class SubscriptionApiController extends ApiController
{
    private SubscriptionRepositoryInterface $subscriptions;
    private Translator $translator;

    public function __construct(
        ?SubscriptionRepositoryInterface $subscriptions = null,
        ?Translator $translator = null
    ) {
        $this->subscriptions = $subscriptions ?? app(SubscriptionRepositoryInterface::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function toggle(Psr7Request $request, int $threadId): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);

        $existing = $this->subscriptions->findOneBy([
            'user_id' => $userId,
            'thread_id' => $threadId,
        ]);

        if ($existing) {
            $this->subscriptions->delete($existing);
            return $this->jsonResponse(['message' => $this->translator->trans('messages.unsubscribed'), 'subscribed' => false]);
        }

        $sub = new ThreadSubscription();
        $sub->user_id = $userId;
        $sub->thread_id = $threadId;
        $this->subscriptions->save($sub);

        return $this->jsonResponse(['message' => $this->translator->trans('messages.subscribed'), 'subscribed' => true], 201);
    }
}
