<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Badge;

use App\Shared\Application\Bus\CommandInterface;

class CreateBadgeCommand implements CommandInterface
{
    public function __construct(
        public string $name,
        public string $description = '',
        public string $icon = 'award',
        public int $minReputation = 100
    ) {
    }
}
