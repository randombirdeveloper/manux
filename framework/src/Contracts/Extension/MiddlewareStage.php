<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

enum MiddlewareStage: string
{
    case TRANSPORT = 'transport';
    case SECURITY = 'security';
    case ROUTING = 'routing';
    case SESSION = 'session';
    case AUTHORIZATION = 'authorization';
    case APPLICATION = 'application';

    public static function order(): array
    {
        return [
            self::TRANSPORT->value,
            self::SECURITY->value,
            self::ROUTING->value,
            self::SESSION->value,
            self::AUTHORIZATION->value,
            self::APPLICATION->value,
        ];
    }

    public static function rank(string|self $stage): int
    {
        $value = $stage instanceof self ? $stage->value : strtolower(trim($stage));

        return match ($value) {
            'transport', 'early', 'initial' => 10,
            'security' => 20,
            'routing' => 30,
            'session' => 40,
            'authorization' => 50,
            'application', 'response' => 60,
            default => 60,
        };
    }
}
