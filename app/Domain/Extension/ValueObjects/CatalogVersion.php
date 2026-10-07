<?php

declare(strict_types=1);

namespace App\Domain\Extension\ValueObjects;

final readonly class CatalogVersion
{
    public function __construct(
        public string $slug,
        public string $version,
        public string $name,
        public array $manifest,
        public string $digest,
        public string $keyId,
        public string $signature,
        public string $artifactUrl,
        public string $publishedAt
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            slug: (string)($data['slug'] ?? ''),
            version: (string)($data['version'] ?? ''),
            name: (string)($data['name'] ?? ''),
            manifest: (array)($data['manifest'] ?? []),
            digest: (string)($data['digest'] ?? ''),
            keyId: (string)($data['key_id'] ?? 'manux-official-2026'),
            signature: (string)($data['signature'] ?? ''),
            artifactUrl: (string)($data['artifact_url'] ?? ''),
            publishedAt: (string)($data['published_at'] ?? '')
        );
    }

    public function toArray(): array
    {
        return [
            'slug' => $this->slug,
            'version' => $this->version,
            'name' => $this->name,
            'manifest' => $this->manifest,
            'digest' => $this->digest,
            'key_id' => $this->keyId,
            'signature' => $this->signature,
            'artifact_url' => $this->artifactUrl,
            'published_at' => $this->publishedAt,
        ];
    }
}
