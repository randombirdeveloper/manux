<?php

declare(strict_types=1);

namespace App\Application\Admin\Badges;

final readonly class BadgeWriteData
{
    public function __construct(
        public string $name,
        public string $description,
        public string $icon,
        public int $minimumReputation,
        public bool $active
    ) {
    }
}
