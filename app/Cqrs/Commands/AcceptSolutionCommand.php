<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Shared\Application\Bus\CommandInterface;

final class AcceptSolutionCommand implements CommandInterface
{
    public function __construct(
        public int $thread_id,
        public int $post_id,
        public int $user_id,
        public bool $is_moderator = false
    ) {
    }
}
