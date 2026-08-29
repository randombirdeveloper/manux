<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Badge;

class CreateBadgeCommand
{
    public function __construct(
        public string $name,
        public string $description = '',
        public string $icon = 'award',
        public int $minReputation = 100
    ) {}
}
