<?php

declare(strict_types=1);

namespace App\Cqrs\Outbox;

use App\Domain\Entities\OutboxMessage;
use App\Events\EventDispatcher;
use App\Events\EventEnvelope;
use App\Events\EventRegistry;
use App\Modules\Operations\Domain\Repository\OutboxRepositoryInterface;
use Throwable;

class OutboxProcessor
{
    private OutboxRepositoryInterface $outbox;
    private EventDispatcher $eventDispatcher;
    private EventRegistry $eventRegistry;
    private int $maxAttempts = 8;
    private int $initialDelaySeconds = 5;
    private int $maxDelaySeconds = 900;
    private int $defaultLeaseSeconds = 120;

    public function __construct(
        ?OutboxRepositoryInterface $outbox = null,
        ?EventDispatcher $eventDispatcher = null,
        ?EventRegistry $eventRegistry = null
    ) {
        $this->outbox = $outbox ?? (function_exists('app') && app()->has(OutboxRepositoryInterface::class)
            ? app(OutboxRepositoryInterface::class)
            : new \App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository());
        $this->eventDispatcher = $eventDispatcher ?? new EventDispatcher();
        $this->eventRegistry = $eventRegistry ?? EventRegistry::getInstance();
    }

    public function processPending(
        int $batchSize = 50,
        int|string|null $tenantId = null,
        ?string $eventType = null
    ): int {
        $claimToken = bin2hex(random_bytes(16));
        $messages = $this->outbox->claimNext(
            $batchSize,
            $this->defaultLeaseSeconds,
            $claimToken,
            $tenantId,
            $eventType
        );

        $processedCount = 0;

        foreach ($messages as $msg) {
            if (!$msg instanceof OutboxMessage || $msg->id === null) {
                continue;
            }

            try {
                $envelope = $this->parseEnvelope($msg);
                $this->dispatchEnvelope($envelope, (string)$msg->claim_token);
                $this->outbox->complete((int)$msg->id, (string)$msg->claim_token);
                $processedCount++;
            } catch (Throwable $e) {
                $attempts = (int)$msg->attempts;
                $isDeadLetter = $attempts >= $this->maxAttempts || $this->isFatalSchemaError($e);
                $retryDelay = $this->calculateBackoffDelay($attempts);

                $this->outbox->fail(
                    (int)$msg->id,
                    (string)$msg->claim_token,
                    $e,
                    $isDeadLetter,
                    $retryDelay
                );
            }
        }

        return $processedCount;
    }

    private function parseEnvelope(OutboxMessage $msg): EventEnvelope
    {
        $rawPayload = (string)$msg->payload;
        $payloadData = json_decode($rawPayload, true);

        if (!is_array($payloadData) && $rawPayload !== '' && $rawPayload !== '{}' && $rawPayload !== '[]') {
            throw new \InvalidArgumentException(__('outbox.errors.invalid_payload'));
        }

        return new EventEnvelope(
            $msg->getEventType(),
            is_array($payloadData) ? $payloadData : [],
            $msg->event_id ?? bin2hex(random_bytes(16)),
            (int)$msg->schema_version,
            (string)$msg->tenant_id,
            $msg->aggregate_type,
            $msg->aggregate_id,
            $msg->created_at,
            $msg->correlation_id,
            $msg->causation_id
        );
    }

    private function dispatchEnvelope(EventEnvelope $envelope, string $claimToken): void
    {
        $eventInstance = $this->eventRegistry->createEventInstance($envelope);

        if ($eventInstance !== null) {
            $consumerKey = get_class($eventInstance);
            if (!$this->outbox->isConsumerAcked($envelope->tenantKey, $envelope->eventId, $consumerKey)) {
                $this->eventDispatcher->dispatch($eventInstance);
                $this->outbox->recordConsumerAck($envelope->tenantKey, $envelope->eventId, $consumerKey);
            }
        } elseif (class_exists(\App\Events\Hook::class)) {
            $hookKey = 'hook_' . $envelope->eventType;
            if (!$this->outbox->isConsumerAcked($envelope->tenantKey, $envelope->eventId, $hookKey)) {
                \App\Events\Hook::doAction($envelope->eventType, $envelope->payload);
                $this->outbox->recordConsumerAck($envelope->tenantKey, $envelope->eventId, $hookKey);
            }
        }
    }

    private function calculateBackoffDelay(int $attempts): int
    {
        $delay = (int)min($this->maxDelaySeconds, $this->initialDelaySeconds * (2 ** max(0, $attempts - 1)));
        $jitter = (int)($delay * (mt_rand(-10, 10) / 100));
        return max(1, $delay + $jitter);
    }

    private function isFatalSchemaError(Throwable $e): bool
    {
        return $e instanceof \InvalidArgumentException && str_contains($e->getMessage(), 'payload');
    }
}
