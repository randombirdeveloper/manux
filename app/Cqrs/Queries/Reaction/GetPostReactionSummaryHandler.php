<?php

declare(strict_types=1);

namespace App\Cqrs\Queries\Reaction;

use App\Domain\Entities\PostReactionSummary;
use App\Modules\Engagement\Domain\Repository\PostReactionRepositoryInterface;

final class GetPostReactionSummaryHandler
{
    public function __construct(private PostReactionRepositoryInterface $repository)
    {
    }

    public function handle(GetPostReactionSummaryQuery $query): PostReactionSummary
    {
        $summaries = $this->repository->summariesForPosts($query->tenantId, [$query->postId], $query->userId);
        $data = $summaries[$query->postId] ?? [
            'post_id' => $query->postId,
            'total' => 0,
            'reactions' => [],
        ];

        return new PostReactionSummary(
            (int)$data['post_id'],
            (int)$data['total'],
            is_array($data['reactions']) ? $data['reactions'] : []
        );
    }
}
