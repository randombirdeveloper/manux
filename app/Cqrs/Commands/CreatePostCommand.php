<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

class CreatePostCommand
{
    public function __construct(
        public int $thread_id,
        public int $user_id,
        public string $content
    ) {}
}

