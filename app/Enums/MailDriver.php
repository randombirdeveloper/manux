<?php

declare(strict_types=1);

namespace App\Enums;

enum MailDriver: string
{
    case Smtp = 'smtp';
    case Native = 'native';
    case Sendmail = 'sendmail';
    case Log = 'log';
    case Disabled = 'disabled';

    public static function fromConfig(string $driver): self
    {
        $normalized = strtolower(trim($driver));
        if ($normalized === 'mail') {
            return self::Native;
        }

        return self::tryFrom($normalized) ?? self::Disabled;
    }
}
