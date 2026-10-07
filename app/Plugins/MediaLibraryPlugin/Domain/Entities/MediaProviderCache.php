<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Domain\Entities;

class MediaProviderCache
{
    public function __construct(
        private ?int $id,
        private string $provider,
        private string $providerItemId,
        private string $mediaType,
        private array $payload,
        private string $expiresAt,
        private string $createdAt
    ) {
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getProvider(): string
    {
        return $this->provider;
    }

    public function getProviderItemId(): string
    {
        return $this->providerItemId;
    }

    public function getMediaType(): string
    {
        return $this->mediaType;
    }

    public function getPayload(): array
    {
        return $this->payload;
    }

    public function getExpiresAt(): string
    {
        return $this->expiresAt;
    }

    public function isExpired(): bool
    {
        return strtotime($this->expiresAt) < time();
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }
}
