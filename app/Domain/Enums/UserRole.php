<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum UserRole: int
{
    case SUPER_ADMIN = 1;
    case ADMIN = 2;
    case MODERATOR = 3;
    case VIP = 4;
    case MEMBER = 5;
    case BANNED = 6;
    case GUEST = 7;

    public function label(): string
    {
        return match ($this) {
            self::SUPER_ADMIN => 'roles.super_admin',
            self::ADMIN => 'roles.admin',
            self::MODERATOR => 'roles.moderator',
            self::VIP => 'roles.vip',
            self::MEMBER => 'roles.member',
            self::BANNED => 'roles.banned',
            self::GUEST => 'roles.guest',
        };
    }

    public function isStaff(): bool
    {
        return match ($this) {
            self::SUPER_ADMIN, self::ADMIN, self::MODERATOR => true,
            default => false,
        };
    }

    public function canModerate(): bool
    {
        return $this->isStaff();
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function fromOrDefault(int|string|null $value): self
    {
        if ($value === null) {
            return self::MEMBER;
        }

        $intValue = filter_var($value, FILTER_VALIDATE_INT);
        if ($intValue === false) {
            return self::MEMBER;
        }

        return self::tryFrom((int)$intValue) ?? self::MEMBER;
    }
}
