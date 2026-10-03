<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use InvalidArgumentException;

enum PluginLifecycleStatus: string
{
    case INSTALLED = 'installed';
    case ACTIVE = 'active';
    case DISABLED = 'disabled';
    case ERROR = 'error';

    public function label(): string
    {
        return match ($this) {
            self::INSTALLED => 'plugins.status.installed',
            self::ACTIVE => 'plugins.status.active',
            self::DISABLED => 'plugins.status.disabled',
            self::ERROR => 'plugins.status.error',
        };
    }

    public static function fromValue(string|self $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        $trimmed = strtolower(trim($value));
        $status = self::tryFrom($trimmed);
        if ($status === null) {
            throw new InvalidArgumentException("plugins.status.invalid_value");
        }

        return $status;
    }

    public static function tryFromValue(string|self|null $value): ?self
    {
        if ($value === null) {
            return null;
        }
        try {
            return self::fromValue($value);
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
