<?php

declare(strict_types=1);

namespace App\Cqrs\Outbox;

use App\Domain\Entities\OutboxMessage;
use App\Modules\Operations\Domain\Repository\OutboxRepositoryInterface;

class OutboxDispatcher
{
    private ?OutboxRepositoryInterface $outbox;

    public function __construct(?OutboxRepositoryInterface $outbox = null)
    {
        if ($outbox !== null) {
            $this->outbox = $outbox;
        } elseif (function_exists('app') && app()->has(OutboxRepositoryInterface::class)) {
            $this->outbox = app(OutboxRepositoryInterface::class);
        } else {
            $this->outbox = null;
        }
    }

    public function dispatch(object $event): OutboxMessage
    {
        if ($this->outbox === null && function_exists('app') && app()->has(OutboxRepositoryInterface::class)) {
            $this->outbox = app(OutboxRepositoryInterface::class);
        }

        if ($this->outbox !== null) {
            $res = $this->outbox->append(get_class($event), (array)$event);
            if ($res instanceof OutboxMessage) {
                return $res;
            }
        }

        $message = new OutboxMessage();
        $message->event_name = get_class($event);
        $message->payload = (string)json_encode($event, JSON_UNESCAPED_UNICODE);
        $message->setStatus(\App\Domain\Enums\OutboxStatus::PENDING);
        return $message;
    }
}
