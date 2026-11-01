<?php

declare(strict_types=1);

namespace App\Enums;

enum SessionDriver: string
{
    case Native = 'file';
    case IsolatedFile = 'isolated_file';

    public static function fromConfig(string $driver): self
    {
        return self::tryFrom(strtolower(trim($driver))) ?? self::IsolatedFile;
    }
}
