<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Tag;

class UpdateTagCommand
{
    public function __construct(
        public int $id,
        public string $name,
        public string $color = '#3b82f6',
        public string $icon = 'tag'
    ) {}
}
