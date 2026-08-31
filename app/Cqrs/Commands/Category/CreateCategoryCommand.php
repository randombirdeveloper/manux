<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Category;

class CreateCategoryCommand
{
    public function __construct(
        public string $name,
        public ?string $description = null,
        public ?int $parentId = null,
        public int $sortOrder = 0,
        public string $color = '#3b82f6',
        public string $icon = 'folder'
    ) {}
}
