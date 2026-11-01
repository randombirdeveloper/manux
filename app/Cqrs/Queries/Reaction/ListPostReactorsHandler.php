<?php

declare(strict_types=1);

namespace App\Cqrs\Queries\Reaction;

use App\Modules\Engagement\Domain\Repository\PostReactionRepositoryInterface;

final class ListPostReactorsHandler
{
    public function __construct(private PostReactionRepositoryInterface $repository)
    {
    }

    public function handle(ListPostReactorsQuery $query): array
    {
        return $this->repository->reactors(
            $query->tenantId,
            $query->postId,
            $query->reactionType,
            $query->limit
        );
    }
}
