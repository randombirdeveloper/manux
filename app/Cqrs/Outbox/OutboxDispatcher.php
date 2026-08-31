<?php

declare(strict_types=1);

namespace App\Cqrs\Outbox;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\OutboxMessage;

class OutboxDispatcher
{
    private EntityStoreInterface $em;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
    }

    public function dispatch(object $event): OutboxMessage
    {
        $message = new OutboxMessage();
        $message->event_name = get_class($event);
        $message->payload = (string)json_encode($event, JSON_UNESCAPED_UNICODE);
        $message->status = 'pending';

        $this->em->persist($message);
        $this->em->flush();

        return $message;
    }
}

