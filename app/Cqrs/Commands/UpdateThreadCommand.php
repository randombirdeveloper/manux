<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Shared\Application\Bus\CommandInterface;

final class UpdateThreadCommand implements CommandInterface
{
    public function __construct(
        public int $thread_id,
        public int $user_id,
        public int $category_id,
        public string $title,
        public string $content,
        public ?int $prefix_id,
        public bool $is_pinned,
        public bool $is_locked
    ) {
    }
}
