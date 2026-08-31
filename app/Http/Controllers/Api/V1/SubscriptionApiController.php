<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\ThreadSubscription;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class SubscriptionApiController extends ApiController
{
    private EntityStoreInterface $em;
    private Translator $translator;

    public function __construct(?EntityStoreInterface $em = null, ?Translator $translator = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function toggle(Psr7Request $request, int $threadId): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);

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
