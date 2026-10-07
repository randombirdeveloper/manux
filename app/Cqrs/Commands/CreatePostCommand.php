<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Shared\Application\Bus\CommandInterface;

class CreatePostCommand implements CommandInterface
{
    public function __construct(
        public int $thread_id,
        public int $user_id,
        public string $content,
        public ?string $guest_nickname = null
    ) {
    }
}
