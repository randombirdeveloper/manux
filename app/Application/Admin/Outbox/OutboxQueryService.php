<?php

declare(strict_types=1);

namespace App\Application\Admin\Outbox;

use App\Domain\Entities\OutboxMessage;
use App\Modules\Operations\Domain\Repository\OutboxRepositoryInterface;

final class OutboxQueryService
{
    public function __construct(
        private readonly OutboxRepositoryInterface $outbox
    ) {
    }

    public function getMessages(int $limit = 100): array
    {
        return $this->outbox->findBy([], ['id' => 'DESC'], $limit);
    }

    public function getStats(array $messages): array
    {
        $total = count($messages);
        $processed = count(array_filter($messages, fn ($m) => $m instanceof OutboxMessage && !empty($m->processed_at)));
        $pending = $total - $processed;

        return [
            'total' => $total,
            'processed' => $processed,
            'pending' => $pending,
        ];
    }
}
