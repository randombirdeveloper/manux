<?php

declare(strict_types=1);

namespace App\Cqrs\Queries\Reaction;

use App\Shared\Application\Bus\QueryInterface;

final class ListPostReactorsQuery implements QueryInterface
{
    public function __construct(
        public int $tenantId,
        public int $postId,
        public string $reactionType,
        public int $limit = 50
    ) {
    }
}
