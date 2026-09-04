<?php

declare(strict_types=1);

namespace App\Cqrs\Outbox;

use App\Events\EventDispatcher;
use App\Modules\Operations\Domain\Repository\OutboxRepositoryInterface;
use Throwable;

class OutboxProcessor
{
    private OutboxRepositoryInterface $outbox;
    private EventDispatcher $eventDispatcher;

    public function __construct(?OutboxRepositoryInterface $outbox = null, ?EventDispatcher $eventDispatcher = null)
    {
        $this->outbox = $outbox ?? app(OutboxRepositoryInterface::class);
        $this->eventDispatcher = $eventDispatcher ?? new EventDispatcher();
    }

    public function processPending(int $batchSize = 50): int
    {
        $messages = $this->outbox->fetchPending($batchSize);
        $processedCount = 0;

        foreach ($messages as $msg) {
            try {
                $payloadData = json_decode((string)$msg->payload, true);
                $eventClass = (string)$msg->event_name;

                if (class_exists($eventClass)) {
                    $event = new $eventClass();
                    if (is_array($payloadData)) {
                        foreach ($payloadData as $k => $v) {
                            if (property_exists($event, (string)$k)) {
                                $event->{$k} = $v;
                            }
                        }
                    }
                    $this->eventDispatcher->dispatch($event);
                }

                $this->outbox->markProcessed((int)$msg->id);
                $processedCount++;
            } catch (Throwable $e) {
                $this->outbox->markFailed((int)$msg->id, $e->getMessage());
            }
        }

        return $processedCount;
    }
}
