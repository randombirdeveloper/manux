<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

class GetUserNotificationsQuery
{
    public function __construct(
        public int $userId,
        public int $limit = 50
    ) {}
}
