<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Shared\Application\Bus\QueryInterface;

class GetThreadListQuery implements QueryInterface
{
    public function __construct(
        public ?int $category_id = null,
        public int $limit = 20,
        public int $offset = 0
    ) {
    }
}
