<?php

declare(strict_types=1);

namespace App\Domain\Extension\ValueObjects;

final readonly class CatalogExtension
{
    public function __construct(
        public int $id,
        public string $slug,
        public string $name,
        public string $description,
        public string $category,
        public array $publisher,
        public ?string $latestVersion,
        public array $capabilities = [],
        public string $contractVersion = '4.0'
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: (int)($data['id'] ?? 0),
            slug: (string)($data['slug'] ?? ''),
            name: (string)($data['name'] ?? ''),
            description: (string)($data['description'] ?? ''),
            category: (string)($data['category'] ?? 'general'),
            publisher: (array)($data['publisher'] ?? []),
            latestVersion: isset($data['latest_version']) ? (string)$data['latest_version'] : null,
            capabilities: (array)($data['capabilities'] ?? []),
            contractVersion: (string)($data['contract_version'] ?? '4.0')
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'name' => $this->name,
            'description' => $this->description,
            'category' => $this->category,
            'publisher' => $this->publisher,
            'latest_version' => $this->latestVersion,
            'capabilities' => $this->capabilities,
            'contract_version' => $this->contractVersion,
        ];
    }
}
