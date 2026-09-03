<?php

declare(strict_types=1);

namespace App\Application\Admin\Outbox;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\OutboxMessage;

final class OutboxQueryService
{
    public function __construct(
        private readonly EntityStoreInterface $entities
    ) {}

    public function getMessages(int $limit = 100): array
    {
        return $this->entities->findBy(OutboxMessage::class, [], ['id' => 'DESC'], $limit);
    }

    public function getStats(array $messages): array
    {
        $total = count($messages);
        $processed = count(array_filter($messages, fn($m) => $m instanceof OutboxMessage && !empty($m->processed_at)));
        $pending = $total - $processed;

        return [
            'total' => $total,
            'processed' => $processed,
            'pending' => $pending,
        ];
    }
}
