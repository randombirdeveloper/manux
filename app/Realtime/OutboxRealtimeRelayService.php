<?php

declare(strict_types=1);

namespace App\Realtime;

use App\Core\Container;
use App\Domain\Entities\OutboxMessage;
use App\Domain\Enums\RealtimeChannel;
use App\Modules\Operations\Domain\Repository\OutboxRepositoryInterface;

final class OutboxRealtimeRelayService
{
    private OutboxRepositoryInterface $outbox;
    private BroadcastManager $broadcaster;

    public function __construct(
        ?OutboxRepositoryInterface $outbox = null,
        ?BroadcastManager $broadcaster = null
    ) {
        $container = Container::getInstance();
        $this->outbox = $outbox ?? $container->get(OutboxRepositoryInterface::class);
        $this->broadcaster = $broadcaster ?? ($container->has(BroadcastManager::class) ? $container->get(BroadcastManager::class) : new BroadcastManager());
    }

    public function relayMessage(OutboxMessage $message): bool
    {
        $eventType = $message->getEventType();
        $payload = is_string($message->payload) ? (json_decode($message->payload, true) ?? []) : [];
        if (!is_array($payload)) {
            $payload = [];
        }

        $channel = $this->resolveChannelForEvent($eventType, $payload);
        if ($channel === null) {
            return false;
        }

        return $this->broadcaster->publish($channel, [
            'event' => $eventType,
            'event_id' => $message->event_id ?? (string)($message->id ?? ''),
            'tenant_id' => $message->tenant_id ?? 1,
            'payload' => $payload,
        ]);
    }

    public function relayBatch(int $batchSize = 25, int $leaseSeconds = 60): int
    {
        $token = bin2hex(random_bytes(16));
        $claimed = $this->outbox->claimNext($batchSize, $leaseSeconds, $token);
        $relayed = 0;

        foreach ($claimed as $msg) {
            if (!$msg instanceof OutboxMessage || $msg->id === null) {
                continue;
            }
            if ($this->relayMessage($msg)) {
                $relayed++;
            }
            $this->outbox->complete((int)$msg->id, $token);
        }

        return $relayed;
    }

    public function resolveChannelForEvent(string $eventType, array $payload): ?string
    {
        return match ($eventType) {
            'thread.created', 'thread.updated', 'post.created' => isset($payload['thread_id'])
                ? RealtimeChannel::THREAD->resolve($payload['thread_id'])
                : (isset($payload['category_id']) ? RealtimeChannel::CATEGORY->resolve($payload['category_id']) : RealtimeChannel::PRESENCE_FORUM->resolve()),
            'notification.created' => isset($payload['user_id'])
                ? RealtimeChannel::USER_NOTIFICATIONS->resolve($payload['user_id'])
                : null,
            'conversation.message.sent' => isset($payload['conversation_id'])
                ? RealtimeChannel::CONVERSATION->resolve($payload['conversation_id'])
                : null,
            'forum.announcement.published' => RealtimeChannel::SYSTEM_ANNOUNCEMENTS->resolve(),
            default => null,
        };
    }
}
