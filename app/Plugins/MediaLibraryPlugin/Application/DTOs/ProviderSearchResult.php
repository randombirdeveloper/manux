<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Application\DTOs;

class ProviderSearchResult
{
    public function __construct(
        public array $items,
        public ?int $totalCount,
        public int $currentPage,
        public bool $hasMore
    ) {
    }
}
