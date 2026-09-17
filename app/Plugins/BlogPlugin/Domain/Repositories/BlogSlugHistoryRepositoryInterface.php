<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Repositories;

use App\Plugins\BlogPlugin\Domain\Entities\BlogSlugHistory;

interface BlogSlugHistoryRepositoryInterface
{
    public function record(string $tenantId, ?int $postId, string $oldSlug, string $newSlug, string $entityType = 'post'): void;
    public function findRedirect(string $tenantId, string $slug, string $entityType = 'post'): ?BlogSlugHistory;
}
