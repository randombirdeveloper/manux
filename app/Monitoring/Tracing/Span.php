<?php

declare(strict_types=1);

namespace App\Monitoring\Tracing;

final class Span
{
    private string $traceId;
    private string $spanId;
    private ?string $parentSpanId;
    private string $name;
    private string $kind;
    private int $startTimeNano;
    private ?int $endTimeNano = null;
    private string $statusCode = 'UNSET';
    private ?string $statusDescription = null;
    private array $attributes = [];
    private array $events = [];

    public function __construct(
        string $name,
        string $traceId,
        string $spanId,
        ?string $parentSpanId = null,
        string $kind = 'INTERNAL',
        ?int $startTimeNano = null,
        array $attributes = []
    ) {
        $this->name = $name;
        $this->traceId = $traceId;
        $this->spanId = $spanId;
        $this->parentSpanId = $parentSpanId;
        $this->kind = $kind;
        $this->startTimeNano = $startTimeNano ?? (int)(hrtime(true) + (microtime(true) - hrtime(true) / 1e9) * 1e9);
        $this->setAttributes($attributes);
    }

    public function getTraceId(): string
    {
        return $this->traceId;
    }

    public function getSpanId(): string
    {
        return $this->spanId;
    }

    public function getParentSpanId(): ?string
    {
        return $this->parentSpanId;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getKind(): string
    {
        return $this->kind;
    }

    public function getStartTimeNano(): int
    {
        return $this->startTimeNano;
    }

    public function getEndTimeNano(): ?int
    {
        return $this->endTimeNano;
    }

    public function getStatusCode(): string
    {
        return $this->statusCode;
    }

    public function getStatusDescription(): ?string
    {
        return $this->statusDescription;
    }

    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function getEvents(): array
    {
        return $this->events;
    }

    public function setAttribute(string $key, mixed $value): self
    {
        $scrubbed = PiiScrubber::scrub($value);
        $this->attributes[$key] = $scrubbed;
        return $this;
    }

    public function setAttributes(array $attributes): self
    {
        foreach ($attributes as $key => $value) {
            $this->setAttribute((string)$key, $value);
        }
        return $this;
    }

    public function addEvent(string $name, array $attributes = []): self
    {
        $this->events[] = [
            'name' => $name,
            'time_unix_nano' => (int)(hrtime(true) + (microtime(true) - hrtime(true) / 1e9) * 1e9),
            'attributes' => PiiScrubber::scrub($attributes),
        ];
        return $this;
    }

    public function setStatus(string $statusCode, ?string $description = null): self
    {
        $this->statusCode = strtoupper($statusCode);
        $this->statusDescription = $description;
        return $this;
    }

    public function end(?int $endTimeNano = null): void
    {
        if ($this->endTimeNano === null) {
            $this->endTimeNano = $endTimeNano ?? (int)(hrtime(true) + (microtime(true) - hrtime(true) / 1e9) * 1e9);
        }
    }

    public function getDurationMs(): float
    {
        $end = $this->endTimeNano ?? (int)(hrtime(true) + (microtime(true) - hrtime(true) / 1e9) * 1e9);
        $diffNano = max(0, $end - $this->startTimeNano);
        return round($diffNano / 1e6, 3);
    }

    public function toOtlpArray(): array
    {
        $otlpAttributes = [];
        foreach ($this->attributes as $key => $val) {
            $otlpAttributes[] = [
                'key' => (string)$key,
                'value' => is_int($val)
                    ? ['intValue' => (string)$val]
                    : (is_bool($val)
                        ? ['boolValue' => $val]
                        : (is_float($val)
                            ? ['doubleValue' => $val]
                            : ['stringValue' => is_string($val) ? $val : (string)json_encode($val)])),
            ];
        }

        $spanData = [
            'traceId' => $this->traceId,
            'spanId' => $this->spanId,
            'name' => $this->name,
            'kind' => $this->mapKindToOtlp($this->kind),
            'startTimeUnixNano' => (string)$this->startTimeNano,
            'endTimeUnixNano' => (string)($this->endTimeNano ?? $this->startTimeNano),
            'attributes' => $otlpAttributes,
            'status' => [
                'code' => $this->mapStatusToOtlp($this->statusCode),
                'message' => $this->statusDescription ?? '',
            ],
        ];

        if ($this->parentSpanId !== null) {
            $spanData['parentSpanId'] = $this->parentSpanId;
        }

        return $spanData;
    }

    private function mapKindToOtlp(string $kind): int
    {
        return match (strtoupper($kind)) {
            'INTERNAL' => 1,
            'SERVER' => 2,
            'CLIENT' => 3,
            'PRODUCER' => 4,
            'CONSUMER' => 5,
            default => 1,
        };
    }

    private function mapStatusToOtlp(string $status): int
    {
        return match (strtoupper($status)) {
            'UNSET' => 0,
            'OK' => 1,
            'ERROR' => 2,
            default => 0,
        };
    }
}
