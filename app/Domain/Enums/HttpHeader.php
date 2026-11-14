<?php

declare(strict_types=1);

namespace App\Domain\Enums;

use ValueError;

enum HttpHeader: string
{
    case Accept = 'Accept';
    case AcceptEncoding = 'Accept-Encoding';
    case AcceptLanguage = 'Accept-Language';
    case Authorization = 'Authorization';
    case CacheControl = 'Cache-Control';
    case ContentType = 'Content-Type';
    case Cookie = 'Cookie';
    case ETag = 'ETag';
    case LayoutVersion = 'X-Layout-Version';
    case Location = 'Location';
    case Origin = 'Origin';
    case RetryAfter = 'Retry-After';
    case SpeculationRules = 'Speculation-Rules';
    case TenantId = 'X-Tenant-ID';
    case Vary = 'Vary';
    case ViewKind = 'X-View-Kind';
    case XRequestedWith = 'X-Requested-With';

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
}

