<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

enum ActivationPolicy: string
{
    case ALWAYS = 'always';
    case DEFAULT = 'default';
    case OPT_IN = 'opt_in';

    public function isMutable(): bool
    {
        return $this !== self::ALWAYS;
    }

    public function isDefaultActive(): bool
    {
        return $this === self::ALWAYS || $this === self::DEFAULT;
    }

    public static function fromString(string $value): self
    {
        return self::tryFrom(strtolower(trim($value))) ?? self::OPT_IN;
    }
}
