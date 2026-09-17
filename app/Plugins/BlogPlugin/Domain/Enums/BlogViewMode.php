<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Enums;

enum BlogViewMode: string
{
    case TOP = 'top';
    case SIDEBAR = 'sidebar';

    public function label(): string
    {
        return match ($this) {
            self::TOP => __('blog.view_mode.top'),
            self::SIDEBAR => __('blog.view_mode.sidebar'),
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function options(): array
    {
        return array_map(
            static fn (self $mode): array => [
                'value' => $mode->value,
                'label' => $mode->label(),
            ],
            self::cases()
        );
    }

    public static function fromOrDefault(?string $value): self
    {
        if ($value === null || $value === '') {
            return self::TOP;
        }

        return self::tryFrom(trim($value)) ?? self::TOP;
    }

    public function isTop(): bool
    {
        return $this === self::TOP;
    }

    public function isSidebar(): bool
    {
        return $this === self::SIDEBAR;
    }
}
