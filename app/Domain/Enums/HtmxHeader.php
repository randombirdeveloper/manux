<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use ValueError;

enum HtmxHeader: string
{
    case Request = 'HX-Request';
    case Boosted = 'HX-Boosted';
    case HistoryRestoreRequest = 'HX-History-Restore-Request';
    case RequestType = 'HX-Request-Type';
    case Source = 'HX-Source';
    case CurrentUrl = 'HX-Current-URL';
    case PushUrl = 'HX-Push-Url';
    case ReplaceUrl = 'HX-Replace-Url';
    case Redirect = 'HX-Redirect';
    case Location = 'HX-Location';
    case Refresh = 'HX-Refresh';
    case Retarget = 'HX-Retarget';
    case Reswap = 'HX-Reswap';
    case Reselect = 'HX-Reselect';
    case Trigger = 'HX-Trigger';

    public static function fromValue(int|string|self $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        return self::from((string) $value);
    }

    public static function tryFromValue(int|string|self|null $value): ?self
    {
        if ($value instanceof self) {
            return $value;
        }

        if ($value === null || $value === '') {
            return null;
        }

        try {
            return self::from((string) $value);
        } catch (ValueError) {
            return null;
        }
    }

    public static function values(): array
    {
        return array_map(
            static fn (self $case): string => $case->value,
            self::cases()
        );
    }

    public static function varying(): array
    {
        return [
            self::Request,
            self::Boosted,
            self::HistoryRestoreRequest,
            self::RequestType,
        ];
    }
}

