<?php

declare(strict_types=1);

namespace App\Modules\Experience\Domain\Repository;

interface PageLayoutRepositoryInterface
{
    public function saveLayout(string $name, string $slug, array $layoutData, string $routePattern = '', string $tenantId = 'default', int $authorId = 0): int;

    public function getLayoutBySlug(string $slug, string $tenantId = 'default'): ?array;

    public function getAllLayouts(string $tenantId = 'default'): array;

    public function deleteLayout(string $slug, string $tenantId = 'default'): bool;

    public function getRevisions(int $layoutId): array;

    public function getDefaultHomeLayout(): array;
}
