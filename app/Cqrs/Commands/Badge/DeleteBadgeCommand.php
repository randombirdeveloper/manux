<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Badge;

class DeleteBadgeCommand
{
    public function __construct(
        public int $id
    ) {}
}
