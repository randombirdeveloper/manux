<?php

declare(strict_types=1);

namespace App\View\ViewModels\Common;

final class StatCardViewModel
{
    public function __construct(
        public readonly string $title,
        public readonly int|string $value,
        public readonly string $icon = 'fa-chart-bar',
        public readonly string $colorTheme = 'brand',
        public readonly ?string $changeLabel = null,
        public readonly ?bool $isPositive = null
    ) {
    }

    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'value' => $this->value,
            'icon' => $this->icon,
            'color_theme' => $this->colorTheme,
            'change_label' => $this->changeLabel,
            'is_positive' => $this->isPositive,
        ];
    }
}
