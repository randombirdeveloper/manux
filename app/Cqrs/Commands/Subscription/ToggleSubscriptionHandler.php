<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Subscription;

use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\ThreadSubscription;
use App\Domain\Repositories\SubscriptionRepositoryInterface;

class ToggleSubscriptionHandler implements CommandHandlerInterface
{
    private SubscriptionRepositoryInterface $subscriptions;

    public function __construct(?SubscriptionRepositoryInterface $subscriptions = null)
    {
        $this->subscriptions = $subscriptions ?? app(SubscriptionRepositoryInterface::class);
    }

    public function handle(object $command): bool
    {
        if (!$command instanceof ToggleSubscriptionCommand) {
            throw new \InvalidArgumentException('Expected instance of ' . ToggleSubscriptionCommand::class);
        }

        $existing = $this->subscriptions->findOneBy([
            'user_id' => $command->userId,
            'thread_id' => $command->threadId,
        ]);

        if ($existing !== null) {
            $this->subscriptions->delete($existing);
            return false;
        }

        $sub = new ThreadSubscription();
        $sub->user_id = $command->userId;
        $sub->thread_id = $command->threadId;

        $this->subscriptions->save($sub);

        return true;
    }
}
