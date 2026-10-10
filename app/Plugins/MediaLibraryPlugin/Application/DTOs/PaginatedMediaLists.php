<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Application\DTOs;

use JsonSerializable;

final class PaginatedMediaLists implements JsonSerializable
{
    public function __construct(
        private readonly array $items,
        private readonly int $total,
        private readonly int $page,
        private readonly int $perPage,
        private readonly int $lastPage,
        private readonly MediaListDiscoveryFilters $filters,
        private readonly array $capabilities = ['tier_lists' => true]
    ) {
    }

    public function getItems(): array
    {
        return $this->items;
    }

    public function getTotal(): int
    {
        return $this->total;
    }

    public function getPage(): int
    {
        return $this->page;
    }

    public function getPerPage(): int
    {
        return $this->perPage;
    }

    public function getLastPage(): int
    {
        return $this->lastPage;
    }

    public function getFilters(): MediaListDiscoveryFilters
    {
        return $this->filters;
    }

    public function getCapabilities(): array
    {
        return $this->capabilities;
    }

    public function hasPages(): bool
    {
        return $this->lastPage > 1;
    }

    public function hasPreviousPage(): bool
    {
        return $this->page > 1;
    }

    public function hasNextPage(): bool
    {
        return $this->page < $this->lastPage;
    }

    public function toArray(): array
    {
        return [
            'data' => array_map(static fn (MediaListCardDTO $card): array => $card->toArray(), $this->items),
            'meta' => [
                'current_page' => $this->page,
                'per_page' => $this->perPage,
                'total' => $this->total,
                'last_page' => $this->lastPage,
                'has_more' => $this->hasNextPage(),
            ],
            'filters' => $this->filters->toArray(),
            'capabilities' => $this->capabilities,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
