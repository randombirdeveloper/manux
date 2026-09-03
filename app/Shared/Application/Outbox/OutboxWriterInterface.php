<?php

declare(strict_types=1);

namespace App\Shared\Application\Outbox;

interface OutboxWriterInterface
{
    public function write(string $eventType, array $payload, ?int $tenantId = null): void;
}
