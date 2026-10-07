<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

final readonly class ContributionEnvelope
{
    public function __construct(
        private string $ownerId,
        private ContributionKind $kind,
        private string $key,
        private int $priority = 100,
        private mixed $payload = null
    ) {
    }

    public function getOwnerId(): string
    {
        return $this->ownerId;
    }

    public function getKind(): ContributionKind
    {
        return $this->kind;
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getPriority(): int
    {
        return $this->priority;
    }

    public function getPayload(): mixed
    {
        return $this->payload;
    }

    public function getIdentity(): string
    {
        return $this->ownerId . ':' . $this->kind->value . ':' . $this->key;
    }
}
