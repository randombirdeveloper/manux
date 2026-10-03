<?php

declare(strict_types=1);

namespace App\Cqrs\Commands;

use App\Shared\Application\Bus\CommandInterface;

class UpdateWikiPostCommand implements CommandInterface
{
    public function __construct(
        public int $postId,
        public int $userId,
        public string $content,
        public ?string $editReason = null,
        public ?int $expectedVersion = null
    ) {
    }
}
