<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Shared\Application\Bus\QueryInterface;

class GetUserConversationsQuery implements QueryInterface
{
    public function __construct(
        public int $userId,
        public int $limit = 20,
        public int $offset = 0
    ) {
    }
}
