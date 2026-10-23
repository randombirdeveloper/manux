<?php

declare(strict_types=1);

namespace Marketplace\Domain\Repository;

interface MarketplaceCatalogRepositoryInterface
{
    public function searchPublishedExtensions(string $query, string $category, int $cursor, int $limit): array;

    public function findActiveExtensionBySlug(string $slug): ?array;

    public function findPublishedVersionsByExtensionId(int $extensionId): array;

    public function findPublishedVersionsBySlug(string $slug): array;

    public function findPublishedPackage(string $slug, string $version): ?array;

    public function findAdvisories(?string $extensionSlug = null): array;

    public function insertExtension(int $publisherId, string $slug, string $name, string $description, string $category, string $repoUrl, string $now): int;
}
