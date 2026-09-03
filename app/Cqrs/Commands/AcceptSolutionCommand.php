<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

final class AcceptSolutionCommand
{
    public function __construct(
        public int $thread_id,
        public int $post_id,
        public int $user_id,
        public bool $is_moderator = false
    ) {
    }
}
