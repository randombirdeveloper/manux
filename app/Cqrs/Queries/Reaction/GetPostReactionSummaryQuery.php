<?php

declare(strict_types=1);

namespace App\Cqrs\Queries\Reaction;

use App\Shared\Application\Bus\QueryInterface;

final class GetPostReactionSummaryQuery implements QueryInterface
{
    public function __construct(
        public int $tenantId,
        public int $postId,
        public ?int $userId = null
    ) {
    }
}
