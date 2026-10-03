<?php

declare(strict_types=1);

namespace App\Queue;

use JsonSerializable;

final class QueueEnvelope implements JsonSerializable
{
    public function __construct(
        private readonly string $jobId,
        private readonly string $jobType,
        private readonly array $payload,
        private readonly string $tenantId = 'default',
        private readonly int $attempt = 0,
        private readonly int $maxAttempts = 3,
        private readonly int $version = 1,
        private readonly ?int $availableAt = null,
        private readonly ?int $leaseUntil = null,
        private readonly ?string $correlationId = null,
        private readonly ?int $createdAt = null
    ) {
    }

    public static function create(
        string $jobType,
        array $payload,
        string $tenantId = 'default',
        int $maxAttempts = 3,
        ?string $correlationId = null
    ): self {
        $now = time();
        $jobId = bin2hex(random_bytes(16));
        $corrId = $correlationId ?? bin2hex(random_bytes(16));

        return new self(
            $jobId,
            $jobType,
            $payload,
            $tenantId,
            0,
            $maxAttempts,
            1,
            $now,
            null,
            $corrId,
            $now
        );
    }

    public static function fromArray(array $data): self
    {
        return new self(
            (string)($data['job_id'] ?? bin2hex(random_bytes(16))),
            (string)($data['job_type'] ?? ''),
            (array)($data['payload'] ?? []),
            (string)($data['tenant_id'] ?? 'default'),
            (int)($data['attempt'] ?? 0),
            (int)($data['max_attempts'] ?? 3),
            (int)($data['version'] ?? 1),
            isset($data['available_at']) ? (int)$data['available_at'] : null,
            isset($data['lease_until']) ? (int)$data['lease_until'] : null,
            isset($data['correlation_id']) ? (string)$data['correlation_id'] : null,
            isset($data['created_at']) ? (int)$data['created_at'] : null
        );
    }

    public function withIncrementedAttempt(int $leaseSeconds = 60): self
    {
        $now = time();
        return new self(
            $this->jobId,
            $this->jobType,
            $this->payload,
            $this->tenantId,
            $this->attempt + 1,
            $this->maxAttempts,
            $this->version,
            $this->availableAt,
            $now + $leaseSeconds,
            $this->correlationId,
            $this->createdAt
        );
    }

    public function getJobId(): string
    {
        return $this->jobId;
    }

    public function getJobType(): string
    {
        return $this->jobType;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }

    public function getTenantId(): string
    {
        return $this->tenantId;
    }

    public function getAttempt(): int
    {
        return $this->attempt;
    }

    public function getMaxAttempts(): int
    {
        return $this->maxAttempts;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    public function getAvailableAt(): ?int
    {
        return $this->availableAt;
    }

    public function getLeaseUntil(): ?int
    {
        return $this->leaseUntil;
    }

    public function getCorrelationId(): ?string
    {
        return $this->correlationId;
    }

    public function getCreatedAt(): ?int
    {
        return $this->createdAt;
    }

    public function isExhausted(): bool
    {
        return $this->attempt >= $this->maxAttempts;
    }

    public function jsonSerialize(): array
    {
        return [
            'job_id' => $this->jobId,
            'job_type' => $this->jobType,
            'payload' => $this->payload,
            'tenant_id' => $this->tenantId,
            'attempt' => $this->attempt,
            'max_attempts' => $this->maxAttempts,
            'version' => $this->version,
            'available_at' => $this->availableAt,
            'lease_until' => $this->leaseUntil,
            'correlation_id' => $this->correlationId,
            'created_at' => $this->createdAt,
        ];
    }
}
