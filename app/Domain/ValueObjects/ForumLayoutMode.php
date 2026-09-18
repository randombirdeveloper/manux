<?php

declare(strict_types=1);

namespace App\Domain\ValueObjects;

enum ForumLayoutMode: string
{
    case Classic = 'classic';
    case Sidebar = 'sidebar';

    public function isClassic(): bool
    {
        return $this === self::Classic;
    }

    public function isSidebar(): bool
    {
        return $this === self::Sidebar;
    }

    public static function fromOrDefault(?string $value, self $default = self::Classic): self
    {
        if ($value === null) {
            return $default;
        }

        return self::tryFrom(strtolower(trim($value))) ?? $default;
    }
}
