<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Shared\Application\Bus\QueryInterface;

class GetUserNotificationsQuery implements QueryInterface
{
    public function __construct(
        public int $userId,
        public int $limit = 50
    ) {
    }
}
