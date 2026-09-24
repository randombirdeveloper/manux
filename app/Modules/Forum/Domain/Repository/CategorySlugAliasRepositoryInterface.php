<?php

declare(strict_types=1);

namespace App\Modules\Forum\Domain\Repository;

interface CategorySlugAliasRepositoryInterface
{
    public function findCategoryByAlias(string $slug): ?int;

    public function recordAlias(int $categoryId, string $oldSlug, ?string $locale = null): void;

    public function isSlugTaken(string $slug, ?int $excludeCategoryId = null): bool;

    public function getAliasesForCategory(int $categoryId): array;
}
