<?php

declare(strict_types=1);

namespace App\Shared\Application\Pagination;

final class Pagination
{
    public function __construct(
        private array $items,
        private int $total,
        private int $page,
        private int $perPage,
        private ?string $nextCursor = null,
        private ?string $prevCursor = null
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

    public function getTotalPages(): int
    {
        return $this->perPage > 0 ? (int)ceil($this->total / $this->perPage) : 1;
    }

    public function hasNextPage(): bool
    {
        return $this->page < $this->getTotalPages();
    }

    public function hasPrevPage(): bool
    {
        return $this->page > 1;
    }

    public function getNextCursor(): ?string
    {
        return $this->nextCursor;
    }

    public function getPrevCursor(): ?string
    {
        return $this->prevCursor;
    }
}
