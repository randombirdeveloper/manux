<?php

declare(strict_types=1);

namespace App\Cqrs\Commands\Category;

use App\Shared\Application\Bus\CommandInterface;

class CreateCategoryCommand implements CommandInterface
{
    public function __construct(
        public string $name,
        public ?string $description = null,
        public ?int $parentId = null,
        public int $sortOrder = 0,
        public string $color = '#3b82f6',
        public string $icon = 'folder',
        public ?string $image = null,
        public ?string $bannerImage = null,
        public bool $enforceUniqueSlug = true
    ) {
    }
}
