<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Badge;

use App\Shared\Application\Bus\CommandInterface;

class UpdateBadgeCommand implements CommandInterface
{
    public function __construct(
        public int $id,
        public string $name,
        public string $description = '',
        public string $icon = 'award',
        public int $minReputation = 100
    ) {
    }
}
