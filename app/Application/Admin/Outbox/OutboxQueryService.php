<?php

declare(strict_types=1);

namespace App\Application\Admin\Outbox;

use App\Domain\Entities\OutboxMessage;
use App\Domain\Enums\OutboxStatus;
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

    public function getDeadLetterMessages(int $limit = 100): array
    {
        return $this->outbox->findBy(['status' => OutboxStatus::DEAD_LETTER->value], ['id' => 'DESC'], $limit);
    }

    public function getMessage(int $id): ?OutboxMessage
    {
        $message = $this->outbox->find($id);
        return $message instanceof OutboxMessage ? $message : null;
    }

    public function getStats(array $messages): array
    {
        $total = count($messages);
        $processed = count(array_filter($messages, fn ($m) => $m instanceof OutboxMessage && !empty($m->processed_at)));
        $pending = count(array_filter($messages, fn ($m) => $m instanceof OutboxMessage && $m->getStatus() === OutboxStatus::PENDING));
        $deadLetter = count(array_filter($messages, fn ($m) => $m instanceof OutboxMessage && $m->getStatus() === OutboxStatus::DEAD_LETTER));

        return [
            'total' => $total,
            'processed' => $processed,
            'pending' => $pending,
            'dead_letter' => $deadLetter,
        ];
    }
}
