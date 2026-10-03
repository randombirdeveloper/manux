<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Repositories\PostbitAuthorStatsRepositoryInterface;
use App\Infrastructure\Persistence\DatabasePostbitAuthorStatsRepository;

final class PostbitAuthorStatsEnricher
{
    private PostbitAuthorStatsRepositoryInterface $repository;

    public function __construct(?PostbitAuthorStatsRepositoryInterface $repository = null)
    {
        $this->repository = $repository instanceof PostbitAuthorStatsRepositoryInterface
            ? $repository
            : new DatabasePostbitAuthorStatsRepository();
    }

    public function enrichBatch(array $authorIds, int $viewerUserId = 0, bool $viewerHasBypassPermission = false): array
    {
        return $this->repository->fetchAuthorStatsBatch($authorIds, $viewerUserId, $viewerHasBypassPermission);
    }
}
