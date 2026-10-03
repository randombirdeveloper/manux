<?php

declare(strict_types=1);

namespace App\Contracts;

interface TelemetryEventInterface
{
    public function getEventName(): string;

    public function getTimestamp(): int;

    public function getTenantId(): string;

    public function getPayload(): array;
}
