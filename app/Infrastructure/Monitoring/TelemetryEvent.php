<?php

declare(strict_types=1);

namespace App\Infrastructure\Monitoring;

use App\Contracts\TelemetryEventInterface;

final class TelemetryEvent implements TelemetryEventInterface
{
    private const SENSITIVE_KEYS = [
        'password',
        'password_hash',
        'token',
        'secret',
        'email',
        'remember_token',
        'cookie',
        'auth',
    ];

    private string $eventName;
    private int $timestamp;
    private string $tenantId;
    private array $payload;

    public function __construct(
        string $eventName,
        array $payload = [],
        string $tenantId = 'default',
        ?int $timestamp = null
    ) {
        $this->eventName = $eventName;
        $this->timestamp = $timestamp ?? time();
        $this->tenantId = $tenantId;
        $this->payload = $this->sanitizePayload($payload);
    }

    public function getEventName(): string
    {
        return $this->eventName;
    }

    public function getTimestamp(): int
    {
        return $this->timestamp;
    }

    public function getTenantId(): string
    {
        return $this->tenantId;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }

    private function sanitizePayload(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string)$key);
            if (in_array($lowerKey, self::SENSITIVE_KEYS, true)) {
                continue;
            }

            if (is_array($value)) {
                $clean[$key] = $this->sanitizePayload($value);
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}
