<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Badge;

use App\Shared\Application\Bus\CommandInterface;

class DeleteBadgeCommand implements CommandInterface
{
    public function __construct(
        public int $id
    ) {
    }
}
