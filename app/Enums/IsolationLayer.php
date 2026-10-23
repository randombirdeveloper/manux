<?php

declare(strict_types=1);

namespace App\Enums;

enum IsolationLayer: string
{
    case Core = 'core';
    case Plugin = 'plugin';
    case Theme = 'theme';
    case Middleware = 'middleware';
    case Event = 'event';
    case View = 'view';
}
