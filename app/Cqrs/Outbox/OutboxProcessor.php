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

        $eventIdsByTenant = [];
        foreach ($messages as $msg) {
            if ($msg instanceof OutboxMessage && $msg->event_id !== null && $msg->event_id !== '') {
                $eventIdsByTenant[(string)$msg->tenant_id][] = (string)$msg->event_id;
            }
        }
        $ackedByTenant = [];
        foreach ($eventIdsByTenant as $tKey => $eIds) {
            $ackedByTenant[(string)$tKey] = $this->outbox->getAckedConsumersForEvents((string)$tKey, $eIds);
        }

        $processedCount = 0;
        $completedClaims = [];

        foreach ($messages as $msg) {
            if (!$msg instanceof OutboxMessage || $msg->id === null) {
                continue;
            }

            try {
                $envelope = $this->parseEnvelope($msg);
                $this->dispatchEnvelope($envelope, $ackedByTenant);
                $completedClaims[(int)$msg->id] = (string)$msg->claim_token;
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

        if ($completedClaims !== []) {
            $this->outbox->completeBatch($completedClaims);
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

    private function dispatchEnvelope(EventEnvelope $envelope, array &$ackedByTenant): void
    {
        $eventInstance = $this->eventRegistry->createEventInstance($envelope);
        $tKey = $envelope->tenantKey;
        $eId = $envelope->eventId;

        if ($eventInstance !== null) {
            $consumerKey = get_class($eventInstance);
            if (empty($ackedByTenant[$tKey][$eId][$consumerKey])) {
                $this->eventDispatcher->dispatch($eventInstance);
                $this->outbox->recordConsumerAck($tKey, $eId, $consumerKey);
                $ackedByTenant[$tKey][$eId][$consumerKey] = true;
            }
        } elseif (class_exists(\App\Events\Hook::class)) {
            $hookKey = 'hook_' . $envelope->eventType;
            if (empty($ackedByTenant[$tKey][$eId][$hookKey])) {
                \App\Events\Hook::doAction($envelope->eventType, $envelope->payload);
                $this->outbox->recordConsumerAck($tKey, $eId, $hookKey);
                $ackedByTenant[$tKey][$eId][$hookKey] = true;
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
