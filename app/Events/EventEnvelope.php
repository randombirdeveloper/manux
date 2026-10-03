<?php

declare(strict_types=1);

namespace App\Events;

use JsonSerializable;

final class EventEnvelope implements JsonSerializable
{
    public string $eventId;
    public string $eventType;
    public int $schemaVersion;
    public string $tenantKey;
    public ?string $aggregateType;
    public ?string $aggregateId;
    public string $occurredAt;
    public ?string $correlationId;
    public ?string $causationId;
    public array $payload;

    public function __construct(
        string $eventType,
        array $payload = [],
        ?string $eventId = null,
        int $schemaVersion = 1,
        string $tenantKey = 'default',
        ?string $aggregateType = null,
        ?string $aggregateId = null,
        ?string $occurredAt = null,
        ?string $correlationId = null,
        ?string $causationId = null
    ) {
        $this->eventType = $eventType;
        $this->payload = $payload;
        $this->eventId = $eventId ?? bin2hex(random_bytes(16));
        $this->schemaVersion = $schemaVersion;
        $this->tenantKey = $tenantKey;
        $this->aggregateType = $aggregateType;
        $this->aggregateId = $aggregateId;
        $this->occurredAt = $occurredAt ?? date('Y-m-d H:i:s');
        $this->correlationId = $correlationId;
        $this->causationId = $causationId;
    }

    public static function fromArray(array $data): self
    {
        $payload = is_array($data['payload'] ?? null)
            ? $data['payload']
            : (is_string($data['payload'] ?? null) ? (array)json_decode((string)$data['payload'], true) : []);

        return new self(
            (string)($data['event_type'] ?? $data['event_name'] ?? 'unknown'),
            $payload,
            isset($data['event_id']) ? (string)$data['event_id'] : null,
            (int)($data['schema_version'] ?? 1),
            (string)($data['tenant_key'] ?? $data['tenant_id'] ?? 'default'),
            isset($data['aggregate_type']) ? (string)$data['aggregate_type'] : null,
            isset($data['aggregate_id']) ? (string)$data['aggregate_id'] : null,
            isset($data['occurred_at']) ? (string)$data['occurred_at'] : (isset($data['created_at']) ? (string)$data['created_at'] : null),
            isset($data['correlation_id']) ? (string)$data['correlation_id'] : null,
            isset($data['causation_id']) ? (string)$data['causation_id'] : null
        );
    }

    public function toArray(): array
    {
        return [
            'event_id' => $this->eventId,
            'event_type' => $this->eventType,
            'schema_version' => $this->schemaVersion,
            'tenant_key' => $this->tenantKey,
            'aggregate_type' => $this->aggregateType,
            'aggregate_id' => $this->aggregateId,
            'occurred_at' => $this->occurredAt,
            'correlation_id' => $this->correlationId,
            'causation_id' => $this->causationId,
            'payload' => $this->payload,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
