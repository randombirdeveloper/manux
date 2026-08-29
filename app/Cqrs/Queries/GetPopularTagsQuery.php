<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

class GetPopularTagsQuery
{
    public function __construct(
        public int $limit = 20
    ) {}
}
