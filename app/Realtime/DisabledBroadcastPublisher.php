<?php

declare(strict_types=1);

namespace App\Realtime;

use App\Application\Contracts\BroadcastPublisherInterface;

final class DisabledBroadcastPublisher implements BroadcastPublisherInterface
{
    public function publish(string $topic, array $data): bool
    {
        return false;
    }

    public function isEnabled(): bool
    {
        return false;
    }
}
