<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

class GetThreadListQuery
{
    public function __construct(
        public ?int $category_id = null,
        public int $limit = 20,
        public int $offset = 0
    ) {}
}

