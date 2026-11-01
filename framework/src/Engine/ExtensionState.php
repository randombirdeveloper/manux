<?php

declare(strict_types=1);

namespace Framework\Engine;

enum ExtensionState: string
{
    case INSTALLED = 'installed';
    case DISCOVERED = 'discovered';
    case ACTIVE = 'active';
    case DISABLED = 'disabled';
    case ERROR = 'error';
    case SAFE_MODE = 'safe_mode';
}
