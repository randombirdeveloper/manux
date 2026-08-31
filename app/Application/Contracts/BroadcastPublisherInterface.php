<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface BroadcastPublisherInterface
{
    public function publish(string $topic, array $data): bool;

    public function isEnabled(): bool;
}
