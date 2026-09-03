<?php

declare(strict_types=1);

namespace App\Application\Admin\Outbox;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\OutboxMessage;

final class OutboxCommandService
{
    public function __construct(
        private readonly EntityStoreInterface $entities
    ) {}

    public function retry(int $id): bool
    {
        return $this->entities->transactional(function () use ($id): bool {
            $message = $this->entities->find(OutboxMessage::class, $id);
            if (!$message instanceof OutboxMessage) {
                return false;
            }

            $message->processed_at = null;
            $this->entities->persist($message);
            $this->entities->flush();
            return true;
        });
    }

    public function purge(): int
    {
        return $this->entities->transactional(function (): int {
            $all = $this->entities->findBy(OutboxMessage::class);
            $count = 0;
            foreach ($all as $msg) {
                if ($msg instanceof OutboxMessage && !empty($msg->processed_at)) {
                    $this->entities->remove($msg);
                    $count++;
                }
            }
            $this->entities->flush();
            return $count;
        });
    }
}
