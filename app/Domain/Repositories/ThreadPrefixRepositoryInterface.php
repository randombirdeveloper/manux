<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\ThreadPrefix;
use App\Modules\Forum\Domain\Repository\ThreadPrefixRepositoryInterface as CanonicalThreadPrefixRepositoryInterface;

interface ThreadPrefixRepositoryInterface extends CanonicalThreadPrefixRepositoryInterface, RepositoryInterface
{
    public function findBySlug(string $slug): ?ThreadPrefix;
    public function saveWithRelations(ThreadPrefix $prefix, array $categoryIds = [], array $roleIds = []): void;
    public function getRoleIds(int $prefixId): array;
}
