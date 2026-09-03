<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

final class DeleteThreadCommand
{
    public function __construct(
        public int $thread_id,
        public int $user_id
    ) {
    }
}
