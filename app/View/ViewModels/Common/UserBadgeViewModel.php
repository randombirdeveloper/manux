<?php

declare(strict_types=1);

namespace App\View\ViewModels\Common;

final class UserBadgeViewModel
{
    public function __construct(
        public readonly string $name,
        public readonly string $slug,
        public readonly string $icon,
        public readonly string $color,
        public readonly ?string $description = null
    ) {
    }

    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'slug' => $this->slug,
            'icon' => $this->icon,
            'color' => $this->color,
            'description' => $this->description,
        ];
    }
}
