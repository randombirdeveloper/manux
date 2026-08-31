<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Bookmark;

class ToggleBookmarkCommand
{
    public function __construct(
        public int $userId,
        public int $threadId
    ) {}
}
