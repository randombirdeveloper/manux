<?php

declare(strict_types=1);

namespace App\Cqrs\Outbox;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\OutboxMessage;
use App\Events\EventDispatcher;

class OutboxProcessor
{
    private EntityStoreInterface $em;
    private EventDispatcher $eventDispatcher;

    public function __construct(?EntityStoreInterface $em = null, ?EventDispatcher $eventDispatcher = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->eventDispatcher = $eventDispatcher ?? new EventDispatcher();
    }

    public function processPending(int $batchSize = 50): int
    {
        $messages = $this->em->findBy(OutboxMessage::class, ['status' => 'pending'], ['id' => 'ASC'], $batchSize);
        $processedCount = 0;

        foreach ($messages as $msg) {

            try {
                $payloadData = json_decode($msg->payload, true);
                $eventClass = $msg->event_name;

                if (class_exists($eventClass)) {
                    $event = new $eventClass();
                    foreach ($payloadData as $k => $v) {
                        if (property_exists($event, $k)) {
                            $event->$k = $v;
                        }
                    }
                    $this->eventDispatcher->dispatch($event);
                }

                $msg->status = 'processed';
                $msg->processed_at = date('Y-m-d H:i:s');
                $this->em->persist($msg);
                $this->em->flush();

                $processedCount++;
            } catch (\Throwable $e) {
                $msg->status = 'failed';
                $this->em->persist($msg);
                $this->em->flush();
            }
        }

        return $processedCount;
    }
}

