<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Entities\ThreadSubscription;
use App\Domain\Enums\SubscriptionLevel;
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
        $this->subscriptions = $subscriptions ?? $this->resolveService(SubscriptionRepositoryInterface::class);
        $this->translator = $translator ?? $this->resolveService(Translator::class);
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
        $sub->level = SubscriptionLevel::WATCHING->value;
        $this->subscriptions->save($sub);

        return $this->jsonResponse(['message' => $this->translator->trans('messages.subscribed'), 'subscribed' => true], 201);
    }

    public function getSubscription(Psr7Request $request, int $threadId): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);

        $existing = $this->subscriptions->findOneBy([
            'user_id' => $userId,
            'thread_id' => $threadId,
        ]);

        if (!$existing instanceof ThreadSubscription) {
            return $this->jsonResponse([
                'subscribed' => false,
                'level' => SubscriptionLevel::NORMAL->value,
            ]);
        }

        return $this->jsonResponse([
            'subscribed' => true,
            'level' => $existing->level ?? SubscriptionLevel::WATCHING->value,
        ]);
    }

    public function updateSubscription(Psr7Request $request, int $threadId): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $levelRaw = (string)($body['level'] ?? 'watching');

        $existing = $this->subscriptions->findOneBy([
            'user_id' => $userId,
            'thread_id' => $threadId,
        ]);

        if ($levelRaw === 'none') {
            if ($existing instanceof ThreadSubscription) {
                $this->subscriptions->delete($existing);
            }
            return $this->jsonResponse([
                'message' => $this->translator->trans('messages.unsubscribed'),
                'subscribed' => false,
                'level' => SubscriptionLevel::NORMAL->value,
            ]);
        }

        $level = SubscriptionLevel::fromValue($levelRaw);

        if (!$existing instanceof ThreadSubscription) {
            $existing = new ThreadSubscription();
            $existing->user_id = $userId;
            $existing->thread_id = $threadId;
        }

        $existing->level = $level->value;
        $this->subscriptions->save($existing);

        return $this->jsonResponse([
            'message' => $this->translator->trans('messages.subscribed'),
            'subscribed' => true,
            'level' => $level->value,
        ]);
    }
}
