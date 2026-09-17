<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Application\Contracts;

use App\Plugins\MediaLibraryPlugin\Application\DTOs\ProviderEntryDTO;
use App\Plugins\MediaLibraryPlugin\Application\DTOs\ProviderSearchResult;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSourceProvider;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;

interface MediaProviderInterface
{
    public function getProvider(): MediaSourceProvider;

    public function isAvailable(): bool;

    public function search(string $query, MediaType $type, int $page = 1, int $perPage = 25): ProviderSearchResult;

    public function getDetails(string $providerItemId, MediaType $type): ?ProviderEntryDTO;
}
