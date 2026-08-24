<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

class LockThreadCommand
{
    public function __construct(
        public int $thread_id,
        public int $user_id
    ) {}
}

