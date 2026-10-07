<?php

declare(strict_types=1);

namespace App\Application\Contracts\Extension;

use App\Domain\Extension\ValueObjects\CatalogExtension;
use App\Domain\Extension\ValueObjects\CatalogVersion;

interface MarketplaceCatalogClientInterface
{
    public function search(array $filters = []): array;

    public function getExtension(string $slug): ?CatalogExtension;

    public function getVersions(string $slug): array;

    public function getPackageMetadata(string $slug, string $version): ?CatalogVersion;

    public function getAdvisories(): array;

    public function testConnection(): bool;
}
