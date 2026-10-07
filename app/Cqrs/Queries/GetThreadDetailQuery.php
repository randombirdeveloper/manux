<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Shared\Application\Bus\QueryInterface;

class GetThreadDetailQuery implements QueryInterface
{
    public function __construct(
        public int $threadId
    ) {
    }
}
