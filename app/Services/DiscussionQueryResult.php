<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Enums\ThreadFilterStatus;
use App\Domain\Enums\ThreadSortMode;

final class DiscussionQueryResult
{
    public function __construct(
        public readonly array $threads,
        public readonly int $total,
        public readonly int $page,
        public readonly int $perPage,
        public readonly int $totalPages,
        public readonly int $offset,
        public readonly ThreadSortMode $sortMode,
        public readonly ?ThreadFilterStatus $statusFilter,
        public readonly ?int $categoryId,
        public readonly ?int $prefixId,
        public readonly bool $unanswered,
        public readonly bool $hasAttachments,
        public readonly bool $mine,
        public readonly ?string $dateFrom,
        public readonly ?string $dateTo
    ) {
    }

    public function toPaginationArray(): array
    {
        return [
            'page' => $this->page,
            'perPage' => $this->perPage,
            'total' => $this->total,
            'totalPages' => $this->totalPages,
            'offset' => $this->offset,
        ];
    }

    public function hasActiveFilters(bool $includeCategory = true, bool $includeSort = false): bool
    {
        if ($includeCategory && $this->categoryId !== null && $this->categoryId > 0) {
            return true;
        }

        if ($includeSort && $this->sortMode !== ThreadSortMode::ACTIVITY) {
            return true;
        }

        return $this->statusFilter !== null
            || ($this->prefixId !== null && $this->prefixId > 0)
            || $this->unanswered
            || $this->hasAttachments
            || $this->mine
            || $this->dateFrom !== null
            || $this->dateTo !== null;
    }

    public function toQueryParameters(bool $includeCategory = true): array
    {
        $params = [];

        if ($this->sortMode !== ThreadSortMode::ACTIVITY) {
            $params['sort'] = $this->sortMode->value;
        }

        if ($this->statusFilter !== null) {
            $params['status'] = $this->statusFilter->value;
        }

        if ($includeCategory && $this->categoryId !== null && $this->categoryId > 0) {
            $params['category_id'] = $this->categoryId;
        }

        if ($this->prefixId !== null && $this->prefixId > 0) {
            $params['prefix'] = $this->prefixId;
        }

        if ($this->unanswered) {
            $params['unanswered'] = 1;
        }

        if ($this->hasAttachments) {
            $params['has_attachments'] = 1;
        }

        if ($this->mine) {
            $params['mine'] = 1;
        }

        if ($this->dateFrom !== null) {
            $params['date_from'] = $this->dateFrom;
        }

        if ($this->dateTo !== null) {
            $params['date_to'] = $this->dateTo;
        }

        if ($this->page > 1) {
            $params['page'] = $this->page;
        }

        return $params;
    }
}
