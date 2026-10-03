<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface PostbitAuthorStatsRepositoryInterface
{
    public function fetchAuthorStatsBatch(array $authorIds, int $viewerUserId = 0, bool $viewerHasBypassPermission = false): array;
}
