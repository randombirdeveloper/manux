<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\ThreadPrefix;

interface ThreadPrefixRepositoryInterface extends RepositoryInterface
{
    public function findBySlug(string $slug): ?ThreadPrefix;
    public function findForCategory(int $categoryId, ?int $roleId = null): array;
    public function saveWithRelations(ThreadPrefix $prefix, array $categoryIds = [], array $roleIds = []): void;
    public function getCategoryIds(int $prefixId): array;
    public function getRoleIds(int $prefixId): array;
}
