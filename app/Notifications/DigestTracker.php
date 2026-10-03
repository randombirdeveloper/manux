<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Domain\Entities\OutboxMessage;
use App\Modules\Operations\Domain\Repository\OutboxRepositoryInterface;

final class DigestTracker
{
    private OutboxRepositoryInterface $outbox;

    public function __construct(?OutboxRepositoryInterface $outbox = null)
    {
        $this->outbox = $outbox ?? (function_exists('app') && app()->has(OutboxRepositoryInterface::class)
            ? app(OutboxRepositoryInterface::class)
            : new \App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository());
    }

    public function hasRunForPeriod(int $userId, string $frequency, string $periodKey): bool
    {
        $needle = '%"user_id":' . $userId . '%"period":"' . $periodKey . '"%';
        return $this->outbox->exists([
            'event_name' => 'digest.sent.' . $frequency,
            'payload' => ['LIKE', $needle],
        ]);
    }

    public function recordRun(int $userId, string $frequency, string $periodKey): void
    {
        $msg = new OutboxMessage();
        $msg->event_name = 'digest.sent.' . $frequency;
        $msg->event_type = 'digest.sent.' . $frequency;
        $msg->payload = (string)json_encode(['user_id' => $userId, 'period' => $periodKey]);
        $msg->created_at = date('Y-m-d H:i:s');
        $this->outbox->save($msg);
    }
}
