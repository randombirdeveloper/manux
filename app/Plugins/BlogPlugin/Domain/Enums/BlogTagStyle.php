<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Enums;

enum BlogTagStyle: string
{
    case LIGHT = 'light';
    case DARK = 'dark';
    case BADGE = 'badge';
}
