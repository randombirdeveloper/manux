<?php

declare(strict_types=1);

namespace App\Http\Pagination;

class Paginator
{
    private array $items;
    private int $total;
    private int $perPage;
    private int $currentPage;
    private int $lastPage;

    public function __construct(array $items, int $total, int $perPage = 15, int $currentPage = 1)
    {
        $this->items = $items;
        $this->total = $total;
        $this->perPage = max(1, $perPage);
        $this->currentPage = max(1, $currentPage);
        $this->lastPage = (int)ceil($total / $this->perPage);
    }

    public function getItems(): array
    {
        return $this->items;
    }

    public function getTotal(): int
    {
        return $this->total;
    }

    public function getPerPage(): int
    {
        return $this->perPage;
    }

    public function getCurrentPage(): int
    {
        return $this->currentPage;
    }

    public function getLastPage(): int
    {
        return $this->lastPage;
    }

    public function toArray(): array
    {
        return [
            'data' => $this->items,
            'meta' => [
                'current_page' => $this->currentPage,
                'last_page' => $this->lastPage,
                'per_page' => $this->perPage,
                'total' => $this->total,
            ],
            'links' => [
                'self' => "?page={$this->currentPage}&per_page={$this->perPage}",
                'next' => $this->currentPage < $this->lastPage ? "?page=" . ($this->currentPage + 1) . "&per_page={$this->perPage}" : null,
                'prev' => $this->currentPage > 1 ? "?page=" . ($this->currentPage - 1) . "&per_page={$this->perPage}" : null,
            ],
        ];
    }
}

