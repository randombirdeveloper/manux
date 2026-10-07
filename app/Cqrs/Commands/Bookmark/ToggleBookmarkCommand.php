<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Bookmark;

use App\Shared\Application\Bus\CommandInterface;

class ToggleBookmarkCommand implements CommandInterface
{
    public function __construct(
        public int $userId,
        public int $threadId
    ) {
    }
}
