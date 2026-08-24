<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

class GetThreadDetailQuery
{
    public function __construct(
        public int $thread_id
    ) {}
}

