<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Shared\Application\Bus\QueryInterface;

class GetPopularTagsQuery implements QueryInterface
{
    public function __construct(
        public int $limit = 20
    ) {
    }
}
